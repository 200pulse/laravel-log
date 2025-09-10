<?php

namespace Pulse\LaravelLog\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class TestPulseCommand extends Command
{
    protected $signature = 'pulse:test {--level=info : Log level to send}';
    protected $description = 'Send a test log to 200Pulse to verify connectivity';

    public function handle(): int
    {
        $apiKey = config('pulse.api_key');
        $project = config('pulse.project');
        $endpoint = config('pulse.endpoint');

        if (empty($apiKey) || empty($project)) {
            $this->error('PULSE_API_KEY and PULSE_PROJECT must be configured.');
            return self::FAILURE;
        }

        $level = strtolower((string)$this->option('level'));
        $message = '200Pulse test log from artisan';
        $context = [
            'project' => $project,
            'endpoint' => $endpoint,
            'cli' => true,
        ];

        $logger = Log::channel('pulse');
        if (method_exists($logger, $level)) {
            $logger->{$level}($message, $context);
        } else {
            $logger->info($message, $context);
        }

        $this->info('Sent test log to 200Pulse using channel "pulse".');
        return self::SUCCESS;
    }
}

