<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Production\ElevenLabsSpeechClient;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

final class ElevenLabsSpeechClientTest extends TestCase
{
    public function test_generation_disabled_by_default_makes_no_http_call(): void
    {
        config(['elevenlabs.preview_enabled' => false, 'elevenlabs.api_key' => 'fake-key']);
        Http::fake();
        try {
            app(ElevenLabsSpeechClient::class)->generateApprovedSample('VoiceA12345678');
            $this->fail('A geração desativada deveria ser negada.');
        } catch (RuntimeException) {
            Http::assertNothingSent();
        }
    }

    public function test_unapproved_voice_is_rejected_without_egress(): void
    {
        config(['elevenlabs.preview_enabled' => true,
            'elevenlabs.api_key' => 'fake-key',
            'elevenlabs.allowed_voice_ids' => ['VoiceA12345678']]);
        Http::fake();
        try {
            app(ElevenLabsSpeechClient::class)->generateApprovedSample('OtherVoice12345');
            $this->fail('A voz não autorizada deveria ser negada.');
        } catch (RuntimeException) {
            Http::assertNothingSent();
        }
    }

    public function test_sends_only_approved_text_voice_and_model(): void
    {
        config(['elevenlabs.preview_enabled' => true,
            'elevenlabs.api_key' => 'fake-key',
            'elevenlabs.allowed_voice_ids' => ['VoiceA12345678'],
            'elevenlabs.model' => 'eleven_v4']);
        Http::fake(['api.elevenlabs.io/*' => Http::response(
            str_repeat('m', 1024), 200, ['Content-Type' => 'audio/mpeg']
        )]);
        $result = app(ElevenLabsSpeechClient::class)->generateApprovedSample('VoiceA12345678');
        self::assertSame(1024, strlen($result));
        Http::assertSentCount(1);
        Http::assertSent(fn ($req) =>
            $req->hasHeader('xi-api-key', 'fake-key')
            && str_contains($req->url(), '/v1/text-to-speech/VoiceA12345678')
            && ($req['text'] ?? null) === ElevenLabsSpeechClient::SAMPLE_TEXT
            && ($req['model_id'] ?? null) === 'eleven_v4'
        );
    }

    public function test_api_error_is_never_returned_as_mp3(): void
    {
        config(['elevenlabs.preview_enabled' => true,
            'elevenlabs.api_key' => 'fake-key',
            'elevenlabs.allowed_voice_ids' => ['VoiceA12345678']]);
        Http::fake(['api.elevenlabs.io/*' => Http::response(
            '{"error":"quota"}', 429, ['Content-Type' => 'application/json']
        )]);
        $this->expectException(RuntimeException::class);
        app(ElevenLabsSpeechClient::class)->generateApprovedSample('VoiceA12345678');
    }
}
