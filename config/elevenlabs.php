<?php

declare(strict_types=1);

/** Amostra editorial ElevenLabs — chave só no servidor; geração negada por padrão. */
return [
    'api_key' => env('ELEVENLABS_API_KEY', ''),
    'preview_enabled' => filter_var(env('ELEVENLABS_PREVIEW_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
    'allowed_voice_ids' => array_values(array_filter(array_map('trim',
        explode(',', (string) env('ELEVENLABS_ALLOWED_VOICE_IDS', ''))))),
    'model' => env('ELEVENLABS_MODEL', 'eleven_v4'),
    'output_format' => 'mp3_44100_128',
];
