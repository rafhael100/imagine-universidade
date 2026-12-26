<?php

declare(strict_types=1);

namespace App\Domain\Production;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Back-end only. Nenhum endpoint público, nenhum retry automático que duplique créditos. */
final class ElevenLabsSpeechClient
{
    public const SAMPLE_TEXT = <<<'TEXT'
Segunda-feira, oito e doze da manhã.

Ana abre o Instagram da loja e vê o número na tela: mil e duzentas visualizações.

Ela sorri. O vídeo foi bem, certo?

Mas então abre o WhatsApp. Nenhuma mensagem perguntando pelo produto.

Na empresa de Bruno, a situação parece melhor. Chegaram cinquenta contatos novos!

Só tem um detalhe: quase ninguém disse o que queria comprar.

Agora, pense comigo: será que essas empresas precisam de mais visualizações? Ou precisam descobrir o que está impedindo o cliente de dar o próximo passo?
TEXT;

    /** @return list<array{voice_id:string,name:string,description:string}> */
    public function listVoices(): array
    {
        $response = Http::withHeaders(['xi-api-key' => $this->apiKey()])
            ->acceptJson()->timeout(30)->get('https://api.elevenlabs.io/v2/voices', [
                'page_size' => 30, 'language' => 'pt',
            ]);
        if (!$response->successful()) {
            throw new RuntimeException('Falha ao consultar vozes na conta ElevenLabs.');
        }
        $voices = $response->json('voices');
        if (!is_array($voices)) {
            throw new RuntimeException('Resposta inesperada ao consultar vozes.');
        }
        $result = [];
        foreach ($voices as $voice) {
            if (!is_array($voice) || !is_string($voice['voice_id'] ?? null)) {
                continue;
            }
            $result[] = [
                'voice_id' => $voice['voice_id'],
                'name' => (string) ($voice['name'] ?? 'Sem nome'),
                'description' => (string) ($voice['description'] ?? ''),
            ];
        }
        return $result;
    }

    public function generateApprovedSample(string $voiceId): string
    {
        if (!config('elevenlabs.preview_enabled', false)) {
            throw new RuntimeException('Geração ElevenLabs desativada.');
        }
        if (!preg_match('/\A[A-Za-z0-9_-]{8,64}\z/D', $voiceId)) {
            throw new RuntimeException('Identificador de voz inválido.');
        }
        $allowed = config('elevenlabs.allowed_voice_ids', []);
        if (!is_array($allowed) || !in_array($voiceId, $allowed, true) || count($allowed) > 2) {
            throw new RuntimeException('Amostra não autorizada para esta voz. Configure no máximo duas vozes.');
        }
        $model = (string) config('elevenlabs.model', 'eleven_v4');
        if (!in_array($model, ['eleven_v4', 'eleven_multilingual_v2'], true)) {
            throw new RuntimeException('Modelo de voz não autorizado.');
        }
        $response = Http::withHeaders([
            'xi-api-key' => $this->apiKey(), 'Accept' => 'audio/mpeg',
        ])->asJson()->timeout(90)->post(
            'https://api.elevenlabs.io/v1/text-to-speech/'.$voiceId.'?output_format=mp3_44100_128',
            ['text' => self::SAMPLE_TEXT, 'model_id' => $model, 'language_code' => 'pt']
        );
        $contentType = strtolower((string) $response->header('Content-Type'));
        $audio = $response->body();
        if (!$response->successful() || !str_contains($contentType, 'audio/')
            || strlen($audio) < 100 || strlen($audio) > 8 * 1024 * 1024) {
            throw new RuntimeException('Resposta sem MP3 válido; não repetir automaticamente.');
        }
        return $audio;
    }

    private function apiKey(): string
    {
        $key = trim((string) config('elevenlabs.api_key', ''));
        if ($key === '') {
            throw new RuntimeException('Chave ElevenLabs não configurada no servidor.');
        }
        return $key;
    }
}
