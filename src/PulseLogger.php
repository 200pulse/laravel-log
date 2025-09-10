<?php

namespace Pulse\LaravelLog;

use Monolog\Handler\AbstractProcessingHandler;
use Monolog\Logger;
use Monolog\LogRecord;

class PulseLogger extends AbstractProcessingHandler
{
    protected PulseClient $client;
    protected string $project;

    public function __construct(PulseClient $client, $level = Logger::DEBUG, bool $bubble = true)
    {
        parent::__construct($level, $bubble);
        $this->client = $client;
    }

    protected function write($record): void
    {
        // Supports Monolog v2 (array) and v3 (LogRecord)
        if ($record instanceof LogRecord) {
            $context = (array)$record->context;
            $extra = [
                'app' => self::config('app.name'),
                'env' => self::config('app.env'),
                'channel' => $record->channel,
            ];
            $payload = [
                'level' => strtoupper($record->level->getName()),
                'message' => is_string($record->message) ? $record->message : json_encode($record->message),
                'context' => array_merge($extra, $context),
                'timestamp' => $record->datetime->format(DATE_ATOM),
            ];
            $this->client->send($payload);
            return;
        }

        // Fallback: array-shaped record (Monolog v2)
        if (is_array($record)) {
            $context = (array)($record['context'] ?? []);
            $extra = [
                'app' => self::config('app.name'),
                'env' => self::config('app.env'),
                'channel' => $record['channel'] ?? 'pulse',
            ];
            $dt = $record['datetime'] ?? null;
            $timestamp = $dt instanceof \DateTimeInterface ? $dt->format(DATE_ATOM) : gmdate('c');

            $levelName = $record['level_name'] ?? (is_int($record['level'] ?? null) ? Logger::getLevelName($record['level']) : 'DEBUG');

            $payload = [
                'level' => strtoupper((string)$levelName),
                'message' => is_string($record['message'] ?? null) ? $record['message'] : json_encode($record['message']),
                'context' => array_merge($extra, $context),
                'timestamp' => $timestamp,
            ];
            $this->client->send($payload);
        }
    }

    // Minimal config helper without requiring Laravel helpers during bootstrap
    protected static function config(string $key, $default = null)
    {
        if (function_exists('config')) {
            return \config($key, $default);
        }
        return $default;
    }
}
