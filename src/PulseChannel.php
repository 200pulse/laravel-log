<?php

namespace Pulse\LaravelLog;

use Monolog\Logger as MonologLogger;
use Psr\Log\LoggerInterface;

class PulseChannel
{
    /**
     * Invoked by Laravel's custom log driver to create a Monolog instance.
     *
     * @param  array  $config
     * @return \Psr\Log\LoggerInterface
     */
    public function __invoke(array $config): LoggerInterface
    {
        $endpoint = $config['endpoint'] ?? self::config('pulse.endpoint', 'https://api.200pulse.com');
        $apiKey = $config['api_key'] ?? self::config('pulse.api_key');
        $project = $config['project'] ?? self::config('pulse.project');
        $timeout = (int)($config['timeout'] ?? self::config('pulse.timeout', 5));

        $level = $config['level'] ?? 'debug';
        $levelObj = $this->resolveLevel($level);

        $client = new PulseClient($endpoint, (string)$apiKey, (string)$project, $timeout);
        $handler = new PulseLogger($client, $levelObj, true);

        $logger = new MonologLogger('pulse');
        $logger->pushHandler($handler);

        return $logger;
    }

    protected static function config(string $key, $default = null)
    {
        if (function_exists('config')) {
            return \config($key, $default);
        }
        return $default;
    }

    /**
     * Resolve log level for Monolog v2/v3 compatibility.
     * @param mixed $level
     * @return mixed
     */
    protected function resolveLevel($level)
    {
        if (is_string($level)) {
            $name = strtoupper($level);
            // Monolog v3 has Level enum/class
            if (class_exists('Monolog\\Level')) {
                return \Monolog\Level::fromName($name);
            }
            // v2 fallback
            return MonologLogger::toMonologLevel($name);
        }
        return $level;
    }
}
