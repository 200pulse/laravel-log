<?php

namespace Pulse\LaravelLog;

use Illuminate\Support\ServiceProvider;

class PulseServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/config/pulse.php', 'pulse');
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/config/pulse.php' => config_path('pulse.php'),
        ], 'pulse-config');

        if ($this->app->runningInConsole()) {
            $this->commands([
                Console\TestPulseCommand::class,
            ]);
        }
    }
}

