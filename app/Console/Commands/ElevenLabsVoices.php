<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Production\ElevenLabsSpeechClient;
use Illuminate\Console\Command;
use Throwable;

final class ElevenLabsVoices extends Command
{
    protected $signature = 'escola:elevenlabs:vozes';
    protected $description = 'DEV: consulta somente leitura das vozes ElevenLabs acessíveis pela API.';

    public function handle(ElevenLabsSpeechClient $client): int
    {
        if (!app()->environment('local', 'testing', 'development', 'dev')) {
            $this->error('Exclusivo de desenvolvimento.');
            return self::FAILURE;
        }
        try {
            foreach ($client->listVoices() as $voice) {
                $this->line($voice['voice_id'].' | '.$voice['name']);
            }
            return self::SUCCESS;
        } catch (Throwable) {
            $this->error('Consulta de vozes falhou. Verifique a chave e o plano.');
            return self::FAILURE;
        }
    }
}
