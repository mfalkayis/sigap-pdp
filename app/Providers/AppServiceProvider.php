<?php

namespace App\Providers;

use App\Contracts\AiServiceInterface;
use App\Services\Ai\GeminiAiService;
use App\Services\Ai\MockAiService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(AiServiceInterface::class, function ($app) {
            $provider = config('ai.provider', 'mock');

            return match ($provider) {
                'gemini' => $app->make(GeminiAiService::class),
                default => $app->make(MockAiService::class),
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}