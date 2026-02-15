<?php

namespace App\Services\Ai;

use App\Contracts\AiProvider;
use App\DTOs\TicketAnalysis;

class MockAiProvider implements AiProvider
{
    private const array REPLIES = [
        'Billing' => 'Thank you for reaching out about your billing concern. I have reviewed your account and will ensure this is resolved promptly. Please allow 1-2 business days for the update to reflect.',
        'Technical Support' => 'I understand you are experiencing a technical issue. I have escalated this to our engineering team. In the meantime, please try clearing your browser cache and restarting the application.',
        'Account Access' => 'I can help you regain access to your account. For security purposes, I have sent a password reset link to your registered email. Please check your inbox and spam folder.',
        'Feature Request' => 'Thank you for your valuable suggestion! I have forwarded your feature request to our product team for consideration in an upcoming release.',
        'Bug Report' => 'Thank you for reporting this bug. Our QA team has been notified and will investigate the issue. We will keep you updated on the fix progress.',
        'General Inquiry' => 'Thank you for contacting us. I am happy to assist you with your inquiry. Please let me know if you need any additional information.',
    ];

    public function analyzeTicket(string $description): TicketAnalysis
    {
        if (app()->environment() !== 'testing') {
            usleep(random_int(500_000, 2_000_000));
        }

        $category = $this->detectCategory($description);
        $sentiment = $this->detectSentiment($description);
        $urgency = $this->detectUrgency($description, $sentiment);

        return new TicketAnalysis(
            category: $category,
            sentiment: $sentiment,
            urgency: $urgency,
            reply: self::REPLIES[$category],
        );
    }

    private function detectCategory(string $description): string
    {
        $lower = mb_strtolower($description);

        return match (true) {
            str_contains($lower, 'bill') || str_contains($lower, 'payment') || str_contains($lower, 'charge') => 'Billing',
            str_contains($lower, 'bug') || str_contains($lower, 'error') || str_contains($lower, 'crash') => 'Bug Report',
            str_contains($lower, 'login') || str_contains($lower, 'password') || str_contains($lower, 'access') => 'Account Access',
            str_contains($lower, 'feature') || str_contains($lower, 'suggest') || str_contains($lower, 'wish') => 'Feature Request',
            str_contains($lower, 'slow') || str_contains($lower, 'not working') || str_contains($lower, 'broken') => 'Technical Support',
            default => 'General Inquiry',
        };
    }

    private function detectUrgency(string $description, string $sentiment): string
    {
        $lower = mb_strtolower($description);

        return match (true) {
            str_contains($lower, 'urgent') || str_contains($lower, 'asap') || str_contains($lower, 'immediately') || str_contains($lower, 'crash') => 'High',
            $sentiment === 'Negative' || str_contains($lower, 'not working') || str_contains($lower, 'broken') => 'Medium',
            default => 'Low',
        };
    }

    private function detectSentiment(string $description): string
    {
        $lower = mb_strtolower($description);

        return match (true) {
            str_contains($lower, 'thank') || str_contains($lower, 'great') || str_contains($lower, 'love') => 'Positive',
            str_contains($lower, 'angry') || str_contains($lower, 'terrible') || str_contains($lower, 'worst') || str_contains($lower, 'hate') => 'Negative',
            default => 'Neutral',
        };
    }
}
