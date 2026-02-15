<?php

namespace Tests\Feature;

use App\Contracts\AiProvider;
use App\Enums\AnalysisStatus;
use App\Jobs\AnalyzeTicketJob;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class TicketTest extends TestCase
{
    use RefreshDatabase;

    public function test_ticket_can_be_created(): void
    {
        $response = $this->postJson('/api/tickets', [
            'title' => 'Cannot login to my account',
            'description' => 'I have been trying to login but keep getting an error message. Please help me access my account.',
        ]);

        $response->assertStatus(201)
            ->assertJson(['message' => 'Ticket created']);

        $this->assertDatabaseHas('tickets', [
            'title' => 'Cannot login to my account',
            'status' => 'Open',
        ]);
    }

    public function test_ticket_is_enriched_after_creation(): void
    {
        $this->postJson('/api/tickets', [
            'title' => 'Billing issue',
            'description' => 'I was charged twice for my subscription payment.',
        ]);

        $this->assertDatabaseHas('tickets', [
            'title' => 'Billing issue',
            'category' => 'Billing',
            'sentiment' => 'Neutral',
            'analysis_status' => 'completed',
        ]);

        $this->assertDatabaseMissing('tickets', [
            'title' => 'Billing issue',
            'suggested_reply' => null,
        ]);
    }

    public function test_ticket_can_be_viewed(): void
    {
        $createResponse = $this->postJson('/api/tickets', [
            'title' => 'Test ticket',
            'description' => 'Test description for a bug report error.',
        ]);

        $ticketId = $createResponse->json('ticket_id');

        $response = $this->getJson("/api/tickets/{$ticketId}");

        $response->assertStatus(200)
            ->assertJsonPath('data.title', 'Test ticket')
            ->assertJsonPath('data.status', 'Open');
    }

    public function test_ticket_creation_requires_title_and_description(): void
    {
        $response = $this->postJson('/api/tickets', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['title', 'description']);
    }

    public function test_ticket_analysis_status_is_pending_before_processing(): void
    {
        $ticket = Ticket::create([
            'title' => 'Test',
            'description' => 'Test description',
        ]);

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'analysis_status' => 'pending',
            'category' => null,
        ]);
    }

    public function test_ticket_marked_as_failed_after_all_retries_exhausted(): void
    {
        $mock = Mockery::mock(AiProvider::class);
        $mock->shouldReceive('analyzeTicket')
            ->andThrow(new RuntimeException('API timeout'));

        $this->app->instance(AiProvider::class, $mock);

        $ticket = Ticket::create([
            'title' => 'Failing ticket',
            'description' => 'This should trigger a failure.',
        ]);

        $job = new AnalyzeTicketJob($ticket);

        // Simulate what queue worker does after all retries fail
        $exception = new RuntimeException('API timeout');
        $job->failed($exception);

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'analysis_status' => 'failed',
            'analysis_error' => 'API timeout',
        ]);
    }

    public function test_job_throws_exception_for_retry(): void
    {
        $mock = Mockery::mock(AiProvider::class);
        $mock->shouldReceive('analyzeTicket')
            ->once()
            ->andThrow(new RuntimeException('Temporary failure'));

        $this->app->instance(AiProvider::class, $mock);

        $ticket = Ticket::create([
            'title' => 'Retry ticket',
            'description' => 'This should be retried.',
        ]);

        $job = new AnalyzeTicketJob($ticket);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Temporary failure');

        $job->handle(app(\App\Services\TicketService::class));
    }

    public function test_show_response_has_expected_structure(): void
    {
        $createResponse = $this->postJson('/api/tickets', [
            'title' => 'Structure test',
            'description' => 'Testing the response structure for a billing payment issue.',
        ]);

        $ticketId = $createResponse->json('ticket_id');

        $response = $this->getJson("/api/tickets/{$ticketId}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'title',
                    'description',
                    'status',
                    'analysis_status',
                    'category',
                    'sentiment',
                    'urgency',
                    'suggested_reply',
                    'created_at',
                    'updated_at',
                ],
            ]);
    }

    public function test_ticket_urgency_is_classified(): void
    {
        $this->postJson('/api/tickets', [
            'title' => 'System crash',
            'description' => 'The entire system crash immediately after deploy. We need this fixed asap!',
        ]);

        $this->assertDatabaseHas('tickets', [
            'title' => 'System crash',
            'urgency' => 'High',
        ]);
    }

    public function test_analysis_error_hidden_when_null(): void
    {
        $createResponse = $this->postJson('/api/tickets', [
            'title' => 'Success ticket',
            'description' => 'A normal billing payment question.',
        ]);

        $ticketId = $createResponse->json('ticket_id');

        $response = $this->getJson("/api/tickets/{$ticketId}");

        $response->assertStatus(200)
            ->assertJsonMissing(['analysis_error']);
    }
}
