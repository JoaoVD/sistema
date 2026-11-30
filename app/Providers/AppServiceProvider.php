<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(\App\Services\Messages\MessageWriter::class, function () {
            return new \App\Services\Messages\ClaudeMessageWriter(
                new \Anthropic\Client(apiKey: config('services.anthropic.key'))
            );
        });
        $this->app->bind(\App\Services\Messages\FollowUpWriter::class, function () {
            return new \App\Services\Messages\ClaudeFollowUpWriter(
                new \Anthropic\Client(apiKey: config('services.anthropic.key'))
            );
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
