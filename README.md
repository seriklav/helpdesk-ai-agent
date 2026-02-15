# Smart Support Ticket System with AI Agent

A Laravel 11 application that automatically analyzes support tickets using AI. When a ticket is submitted, it is asynchronously enriched with category, sentiment, urgency, and a suggested reply.

## Architecture Overview

```
POST /api/tickets
      │
      ▼
┌─────────────┐     ┌──────────────────┐     ┌────────────────┐
│  Controller  │────▶│  Queue Job       │────▶│  TicketService │
│  (store)     │     │  (Redis, 3 tries)│     │                │
└─────────────┘     └──────────────────┘     └───────┬────────┘
      │                                              │
      ▼                                              ▼
  201 Created                                ┌───────────────┐
  (immediate)                                │  AiProvider    │
                                             │  (interface)   │
                                             └───┬───────┬───┘
                                                 │       │
                                        ┌────────┘       └────────┐
                                        ▼                         ▼
                                 MockAiProvider            OpenAiProvider
```

### Project Structure

```
app/
├── Contracts/
│   └── AiProvider.php              # AI provider interface
├── DTOs/
│   └── TicketAnalysis.php          # Immutable DTO with validation
├── Enums/
│   ├── AnalysisStatus.php          # pending / completed / failed
│   └── TicketStatus.php            # Open / Resolved
├── Http/
│   ├── Controllers/Api/
│   │   └── TicketController.php
│   ├── Requests/
│   │   └── StoreTicketRequest.php
│   └── Resources/
│       └── TicketResource.php      # Explicit API response contract
├── Jobs/
│   └── AnalyzeTicketJob.php        # Async job with 3 retries
├── Models/
│   └── Ticket.php
├── Providers/
│   └── AppServiceProvider.php      # AI provider binding
└── Services/
    ├── TicketService.php           # Business logic
    └── Ai/
        ├── MockAiProvider.php      # Fake AI for dev/testing
        └── OpenAiProvider.php      # Real OpenAI integration
```

## Tech Stack

- **PHP 8.2+** / **Laravel 11**
- **PostgreSQL** — primary database
- **Redis** — queue driver for async job processing
- **Laravel Sail** — Docker-based local environment
- **OpenAI API** (or Mock provider) — ticket analysis

## Setup

### Prerequisites

- Docker & Docker Compose

### Installation

```bash
# Clone the repository
git clone https://github.com/seriklav/helpdesk-ai-agent.git
cd helpdesk-ai-agent

# Copy environment file
cp .env.example .env

# Install dependencies (vendor/ is not in the repo, so bootstrap via Docker)
docker run --rm \
    -u "$(id -u):$(id -g)" \
    -v "$(pwd):/var/www/html" \
    -w /var/www/html \
    laravelsail/php85-composer:latest \
    composer install --ignore-platform-reqs

# Start Sail containers
./vendor/bin/sail up -d

# Generate app key
./vendor/bin/sail artisan key:generate

# Run migrations
./vendor/bin/sail artisan migrate

# Run tests to verify everything works
./vendor/bin/sail artisan test

# Start the queue worker (in a separate terminal)
./vendor/bin/sail artisan queue:work
```

### AI Provider Configuration

By default, the app uses the **Mock AI Provider** (`AI_PROVIDER=mock`).

To use OpenAI:

```env
AI_PROVIDER=openai
OPENAI_API_KEY=sk-your-key-here
OPENAI_MODEL=gpt-4o-mini
```

## Data Model

The `tickets` table contains:

| Field | Type | Description |
|-------|------|-------------|
| `id` | bigint | Primary key |
| `title` | string | Ticket title |
| `description` | text | Ticket body |
| `status` | enum(Open, Resolved) | Ticket lifecycle status |
| `analysis_status` | enum(pending, completed, failed) | AI processing status |
| `category` | string (nullable) | AI-classified category |
| `sentiment` | string (nullable) | AI-classified sentiment |
| `urgency` | string (nullable) | AI-classified urgency (Low/Medium/High) |
| `suggested_reply` | text (nullable) | AI-generated reply |
| `analysis_error` | text (nullable) | Error message if AI analysis failed |
| `created_at` | timestamp | Creation time |
| `updated_at` | timestamp | Last update time |

## API Endpoints

### Create Ticket

```
POST /api/tickets
Content-Type: application/json

{
  "title": "Cannot login to my account",
  "description": "I keep getting an error when trying to login. Please help."
}
```

**Response (201):**

```json
{
  "message": "Ticket created",
  "ticket_id": 1
}
```

AI enrichment happens asynchronously via the Redis queue.

### View Ticket

```
GET /api/tickets/{id}
```

**Response (200) — after AI enrichment:**

```json
{
  "data": {
    "id": 1,
    "title": "Cannot login to my account",
    "description": "I keep getting an error when trying to login. Please help.",
    "status": "Open",
    "analysis_status": "completed",
    "category": "Account Access",
    "sentiment": "Neutral",
    "urgency": "Medium",
    "suggested_reply": "I can help you regain access to your account...",
    "created_at": "2025-02-15T12:00:00.000000Z",
    "updated_at": "2025-02-15T12:00:01.000000Z"
  }
}
```

**Response (200) — before AI enrichment:**

```json
{
  "data": {
    "id": 1,
    "title": "Cannot login to my account",
    "description": "I keep getting an error when trying to login. Please help.",
    "status": "Open",
    "analysis_status": "pending",
    "category": null,
    "sentiment": null,
    "urgency": null,
    "suggested_reply": null,
    "created_at": "2025-02-15T12:00:00.000000Z",
    "updated_at": "2025-02-15T12:00:00.000000Z"
  }
}
```

**Response (200) — if AI analysis failed:**

```json
{
  "data": {
    "id": 1,
    "title": "...",
    "description": "...",
    "status": "Open",
    "analysis_status": "failed",
    "category": null,
    "sentiment": null,
    "urgency": null,
    "suggested_reply": null,
    "analysis_error": "AI analysis failed: 401 Unauthorized",
    "created_at": "2025-02-15T12:00:00.000000Z",
    "updated_at": "2025-02-15T12:00:03.000000Z"
  }
}
```

Note: `analysis_error` is only present in the response when it is not null.

## Running Tests

```bash
./vendor/bin/sail artisan test
```

Tests use `QUEUE_CONNECTION=sync` so jobs execute synchronously, and `AI_PROVIDER=mock` for deterministic results.

### Test Coverage (10 tests)

| Test | What it verifies |
|------|-----------------|
| `test_ticket_can_be_created` | POST creates ticket with status=Open |
| `test_ticket_is_enriched_after_creation` | AI fills category, sentiment, analysis_status=completed |
| `test_ticket_can_be_viewed` | GET returns ticket data via TicketResource |
| `test_ticket_creation_requires_title_and_description` | 422 on missing fields |
| `test_ticket_analysis_status_is_pending_before_processing` | Default analysis_status=pending |
| `test_ticket_marked_as_failed_after_all_retries_exhausted` | failed() marks ticket as failed with error |
| `test_job_throws_exception_for_retry` | Exception propagates from handle() for queue retries |
| `test_show_response_has_expected_structure` | Strict JSON structure contract |
| `test_ticket_urgency_is_classified` | Urgency=High for crash+asap keywords |
| `test_analysis_error_hidden_when_null` | analysis_error absent on successful tickets |

## Prompt Strategy

### System Prompt

```
You are a helpful Customer Support Agent that analyzes support tickets.

Your task:
1. Categorize the ticket into one of: Billing, Technical Support,
   Account Access, Feature Request, Bug Report, General Inquiry.
2. Determine the sentiment: Positive, Neutral, or Negative.
3. Determine the urgency: Low, Medium, or High.
4. Suggest a professional, empathetic reply to the customer.

Rules:
- Return ONLY valid JSON. No markdown, no explanations, no extra text.
- Use exactly this format:
{"category":"...","sentiment":"...","urgency":"...","reply":"..."}
```

### How Valid JSON Output is Enforced

1. **System prompt** explicitly instructs: *"Return ONLY valid JSON. No markdown, no explanations, no extra text."*
2. **OpenAI `response_format`** is set to `{"type": "json_object"}` — the API guarantees structurally valid JSON output.
3. **Low temperature (0.3)** reduces creative deviation, keeping output structured and predictable.
4. **Exact format specification** in the prompt: `{"category":"...","sentiment":"...","urgency":"...","reply":"..."}` — leaves no ambiguity.
5. **DTO validation** (`TicketAnalysis::fromArray()`) validates all fields exist, are non-empty strings, and category/sentiment/urgency values are from allowed lists. Invalid responses throw `InvalidArgumentException`.

### How Hallucinations Are Minimized

1. **Constrained categories** — the prompt lists exactly 6 valid categories; the DTO rejects anything else.
2. **Constrained sentiment** — only 3 values allowed (Positive, Neutral, Negative); validated in DTO.
3. **Constrained urgency** — only 3 values allowed (Low, Medium, High); validated in DTO.
4. **Task-focused prompt** — the AI is given a single, clear task with no room for tangential responses.
5. **`max_tokens: 500`** — prevents excessively long, rambling replies.
6. **Mock provider** uses keyword-based detection as a development fallback, guaranteeing deterministic output without any AI hallucination risk.

## Engineering Decisions

### Why Async Processing?

AI API calls take 1-5 seconds. Processing synchronously would block the HTTP response, degrading UX. By dispatching a queue job, the API responds in ~50ms while AI analysis happens in the background. The client can poll `GET /api/tickets/{id}` and check `analysis_status` to see when enrichment is complete.

### Why Redis?

Redis is an in-memory store optimized for queue workloads. Compared to database queues, Redis offers lower latency, higher throughput, and no table locking overhead. It's the recommended queue driver for Laravel in production.

### Why Laravel Sail?

Sail provides a consistent Docker environment with PHP, PostgreSQL, Redis, and all extensions pre-configured. It eliminates "works on my machine" problems and makes the project immediately runnable on any system with Docker.

### Why a Service Layer?

The `TicketService` separates business logic from both the controller (HTTP concern) and the job (queue concern). This makes the AI analysis logic testable independently and reusable across different entry points (API, CLI, webhooks).

### Why an Interface for the AI Provider?

The `AiProvider` interface enables:
- **Swapping providers** without changing business logic (OpenAI -> Anthropic -> local model)
- **Testing** with `MockAiProvider` — no API key needed, deterministic output
- **Development** without network dependencies — the mock simulates real latency (skipped in tests)
- **Dependency inversion** — high-level modules don't depend on low-level API details

The binding is configured in `AppServiceProvider` and controlled by a single `AI_PROVIDER` env variable.

### Retry Strategy

`AnalyzeTicketJob` is configured with `tries: 3` and `backoff: 10` seconds. If `handle()` throws an exception, the queue worker retries up to 3 times. After all retries are exhausted, `failed()` is called, which sets `analysis_status=failed` and records the error message in `analysis_error`. This ensures transient failures (API timeouts, rate limits) are retried automatically, while permanent failures are clearly marked for investigation.
