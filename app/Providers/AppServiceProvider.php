<?php

namespace App\Providers;

use App\Contracts\AiProvider;
use App\Services\Ai\MockAiProvider;
use App\Services\Ai\OpenAiProvider;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(AiProvider::class, function () {
            return match (config('ai.provider')) {
                'openai' => new OpenAiProvider(
                    apiKey: config('ai.openai.api_key'),
                    model: config('ai.openai.model'),
                ),
                default => new MockAiProvider(),
            };
        });
    }

    public function boot(): void
    {
        //
    }
}
