<?php

return [
    'enabled' => env('KARMA_ENABLED', env('APP_ENV') === 'local'),
    'url' => env('KARMA_OLLAMA_URL', 'http://127.0.0.1:11434'),
    'embedding' => env('KARMA_EMBEDDING', 'qwen3-embedding:0.6b'),
    'model' => env('KARMA_MODEL', 'qwen2.5:1.5b'),
];
