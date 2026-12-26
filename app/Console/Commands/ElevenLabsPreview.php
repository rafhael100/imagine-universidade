<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Production\ElevenLabsSpeechClient;
use Illuminate\Console\Command;
use Throwable;

final class ElevenLabsPreview extends Command
{
    protected $signature = 'escola:elevenlabs:amostra
        {voz : Voice ID previamente permitido}
        {--confirmar-creditos : Confirma consumo de créditos para esta única geração}';

    protected $description = 'DEV: gera até duas amostras privadas de 40 segundos, sem publicação.';

    public function handle(ElevenLabsSpeechClient $client): int
    {
        if (!app()->environment('local', 'testing', 'development', 'dev')) {
            $this->error('Exclusivo de desenvolvimento.');
            return self::FAILURE;
        }
        if (!$this->option('confirmar-creditos')) {
            $this->error('Exigido --confirmar-creditos; uma geração pode consumir créditos.');
            return self::FAILURE;
        }
        $id = (string) $this->argument('voz');
        if (!preg_match('/\A[A-Za-z0-9_-]{8,64}\z/D', $id)) {
            $this->error('Voz inválida.');
            return self::FAILURE;
        }
        $dir = storage_path('app/private/voice-previews');
        if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
            $this->error('Diretório privado indisponível.');
            return self::FAILURE;
        }
        $lock = fopen($dir.'/.preview.lock', 'c+');
        if (!$lock || !flock($lock, LOCK_EX)) {
            $this->error('Bloqueio exclusivo indisponível.');
            return self::FAILURE;
        }
        try {
            $file = $dir.'/amostra_'.$id.'.mp3';
            if (is_file($file)) {
                $this->warn('Amostra já existe; nenhuma nova chamada foi realizada.');
                return self::SUCCESS;
            }
            if (count(glob($dir.'/amostra_*.mp3') ?: []) >= 2) {
                $this->error('Limite de duas amostras atingido.');
                return self::FAILURE;
            }
            $audio = $client->generateApprovedSample($id);
            $temp = tempnam($dir, '.partial-');
            if (!$temp || file_put_contents($temp, $audio, LOCK_EX) !== strlen($audio)) {
                if ($temp) @unlink($temp);
                throw new \RuntimeException('Falha no armazenamento.');
            }
            chmod($temp, 0600);
            if (!rename($temp, $file)) {
                @unlink($temp);
                throw new \RuntimeException('Falha ao finalizar áudio.');
            }
            $this->info('Amostra armazenada em área privada para aprovação editorial.');
            return self::SUCCESS;
        } catch (Throwable) {
            $this->error('Geração falhou. Verifique plano, segredo e créditos antes de nova tentativa.');
            return self::FAILURE;
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }
}
