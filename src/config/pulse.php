<?php

return [
    'api_key' => env('PULSE_API_KEY', ''),
    'project' => env('PULSE_PROJECT', ''),
    'endpoint' => env('PULSE_ENDPOINT', 'https://api.200pulse.com'),
    'timeout' => env('PULSE_TIMEOUT', 5),
];

