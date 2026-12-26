# Imagine Escola de Negócios — ElevenLabs em Dev, sem implantação

**Estado:** proposta de integração em código, não conectada à conta e não publicada.

- Laravel 13, cliente backend \`App\Domain\Production\ElevenLabsSpeechClient\`.
- Não cria rotas públicas, não modifica Portal/Conta, sem credenciais no repositório.
- TTS DESABILITADO por padrão; comando restrito a ambientes dev/local/testing.
- Vozes podem ser consultadas com \`php artisan escola:elevenlabs:vozes\` após configurar chave no **servidor**.
- Para gerar até duas amostras, configurar \`ELEVENLABS_ALLOWED_VOICE_IDS=vozA,vozB\` e \`ELEVENLABS_PREVIEW_ENABLED=true\`, confirmar créditos e executar:
  \`php artisan escola:elevenlabs:amostra VOICE_ID --confirmar-creditos\`.
- O MP3 fica sob \`storage/app/private/voice-previews\`; não é publicado nem exposto.
- Não inserir chave neste chat, em commits, no front-end, nem em downloads.
- Não gerar a aula completa antes de aprovação expressa da voz.
- Para utilizar os áudios em cursos comerciais, conferir condições comerciais e licença do plano/voz.
- Plano gratuito ElevenAPI pode restringir uso de vozes da biblioteca via API.
- Falhas não são reenviadas automaticamente, evitando consumo duplicado sem confirmação.
- A aprovação de uma amostra não equivale a autorização para alterações na VPS ou publicação.

Fonte: https://elevenlabs.io/docs/api-reference/text-to-speech/convert
