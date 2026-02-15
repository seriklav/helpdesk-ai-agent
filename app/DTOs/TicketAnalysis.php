<?php

namespace App\DTOs;

use InvalidArgumentException;

final readonly class TicketAnalysis
{
    private const array VALID_CATEGORIES = [
        'Billing',
        'Technical Support',
        'Account Access',
        'Feature Request',
        'Bug Report',
        'General Inquiry',
    ];

    private const array VALID_SENTIMENTS = ['Positive', 'Neutral', 'Negative'];

    private const array VALID_URGENCIES = ['Low', 'Medium', 'High'];

    public function __construct(
        public string $category,
        public string $sentiment,
        public string $urgency,
        public string $reply,
    ) {}

    public static function fromArray(array $data): self
    {
        foreach (['category', 'sentiment', 'urgency', 'reply'] as $key) {
            if (! isset($data[$key]) || ! is_string($data[$key]) || trim($data[$key]) === '') {
                throw new InvalidArgumentException("Missing or empty required field: {$key}");
            }
        }

        if (! in_array($data['category'], self::VALID_CATEGORIES, true)) {
            throw new InvalidArgumentException("Invalid category: {$data['category']}");
        }

        if (! in_array($data['sentiment'], self::VALID_SENTIMENTS, true)) {
            throw new InvalidArgumentException("Invalid sentiment: {$data['sentiment']}");
        }

        if (! in_array($data['urgency'], self::VALID_URGENCIES, true)) {
            throw new InvalidArgumentException("Invalid urgency: {$data['urgency']}");
        }

        return new self(
            category: $data['category'],
            sentiment: $data['sentiment'],
            urgency: $data['urgency'],
            reply: $data['reply'],
        );
    }
}
