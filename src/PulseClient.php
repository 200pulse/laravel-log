<?php

namespace Pulse\LaravelLog;

use Throwable;

class PulseClient
{
    protected string $endpoint;
    protected string $apiKey;
    protected string $project;
    protected int $timeout;

    public function __construct(string $endpoint, string $apiKey, string $project, int $timeout = 5)
    {
        $this->endpoint = rtrim($endpoint, '/');
        $this->apiKey = $apiKey;
        $this->project = $project;
        $this->timeout = $timeout;
    }

    public function send(array $payload): void
    {
        // Ensure required fields
        $payload['project'] = $payload['project'] ?? $this->project;

        $url = $this->endpoint . '/api/logs';
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($body === false) {
            // Nothing we can do — avoid recursive logging
            return;
        }

        // Prefer curl if available for portability
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $this->timeout);
            curl_setopt($ch, CURLOPT_TIMEOUT, $this->timeout);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Bearer ' . $this->apiKey,
                'Content-Type: application/json',
                'Accept: application/json',
            ]);
            try {
                curl_exec($ch);
                // We intentionally ignore response/body; best-effort fire-and-forget
            } catch (Throwable $e) {
                // swallow — avoid infinite log loops
            } finally {
                if (is_resource($ch)) {
                    curl_close($ch);
                }
            }
            return;
        }

        // Fallback to streams
        try {
            $opts = [
                'http' => [
                    'method' => 'POST',
                    'header' => implode("\r\n", [
                        'Authorization: Bearer ' . $this->apiKey,
                        'Content-Type: application/json',
                        'Accept: application/json',
                    ]),
                    'content' => $body,
                    'timeout' => $this->timeout,
                ],
            ];
            $context = stream_context_create($opts);
            @file_get_contents($url, false, $context);
        } catch (Throwable $e) {
            // swallow — avoid infinite log loops
        }
    }
}

