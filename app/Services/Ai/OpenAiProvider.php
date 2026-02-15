<?php

namespace App\Services\Ai;

use App\Contracts\AiProvider;
use App\DTOs\TicketAnalysis;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class OpenAiProvider implements AiProvider
{
    private const string API_URL = 'https://api.openai.com/v1/chat/completions';

    private const string SYSTEM_PROMPT = <<<'PROMPT'
You are a helpful Customer Support Agent that analyzes support tickets.

Your task:
1. Categorize the ticket into one of: Billing, Technical Support, Account Access, Feature Request, Bug Report, General Inquiry.
2. Determine the sentiment: Positive, Neutral, or Negative.
3. Determine the urgency: Low, Medium, or High.
4. Suggest a professional, empathetic reply to the customer.

Rules:
- Return ONLY valid JSON. No markdown, no explanations, no extra text.
- Use exactly this format:
{"category":"...","sentiment":"...","urgency":"...","reply":"..."}
PROMPT;

    public function __construct(
        private readonly string $apiKey,
        private readonly string $model = 'gpt-4o-mini',
    ) {}

    public function analyzeTicket(string $description): TicketAnalysis
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->apiKey}",
                'Content-Type' => 'application/json',
            ])->timeout(30)->post(self::API_URL, [
                'model' => $this->model,
                'temperature' => 0.3,
                'max_tokens' => 500,
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    ['role' => 'system', 'content' => self::SYSTEM_PROMPT],
                    ['role' => 'user', 'content' => "Analyze this support ticket:\n\n{$description}"],
                ],
            ]);

            $response->throw();

            $content = $response->json('choices.0.message.content');
            $data = json_decode($content, true, 512, JSON_THROW_ON_ERROR);

            return TicketAnalysis::fromArray($data);
        } catch (RequestException $e) {
            Log::error('OpenAI API request failed', ['error' => $e->getMessage()]);
            throw new RuntimeException('AI analysis failed: ' . $e->getMessage());
        } catch (\JsonException $e) {
            Log::error('Failed to parse OpenAI response', ['error' => $e->getMessage()]);
            throw new RuntimeException('AI returned invalid JSON: ' . $e->getMessage());
        }
    }
}
