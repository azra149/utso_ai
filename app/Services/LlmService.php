<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Tüm yapay zeka ajanlarının ortak kullandığı servis.
 * Talimatı sırayla dener: yerel Ollama -> Gemini -> yedek sağlayıcı (Groq vb.).
 * İlk geçerli JSON cevabı veren sağlayıcının cevabı kullanılır.
 */
class LlmService
{
    /** Son başarılı cevabı hangi modelin verdiği (analiz kaydına yazılır) */
    public ?string $sonModel = null;

    /**
     * Talimatı gönderir, cevabı JSON olarak çözüp dizi döndürür.
     * Hiçbir sağlayıcı geçerli bir cevap vermezse null döner.
     */
    public function json(string $prompt, ?callable $gecerli = null): ?array
    {
        // Sıra .env içindeki LLM_SIRA ile değiştirilebilir (varsayılan: gemini, yedek, ollama)
        $sira = array_values(array_intersect(
            array_map('trim', explode(',', (string) config('services.llm_sira', 'gemini,yedek,ollama'))),
            ['ollama', 'gemini', 'yedek']
        ));
        if (! $sira) {
            $sira = ['gemini', 'yedek', 'ollama'];
        }

        foreach ($sira as $saglayici) {
            $this->sonModel = null;

            $metin = $this->{$saglayici}($prompt);
            if ($metin === null) {
                continue;
            }

            $sonuc = $this->jsonCikar($metin);
            // Cevap boş ya da yetersizse (örn. çok kısa özet) sıradaki sağlayıcı denenir
            if (! empty($sonuc) && ($gecerli === null || $gecerli($sonuc))) {
                return $sonuc;
            }

            Log::warning('LlmService: cevap geçerli JSON değil, sıradaki sağlayıcı deneniyor. Model: ' . $this->sonModel);
        }

        $this->sonModel = null;

        return null;
    }

    private function jsonCikar(string $metin): ?array
    {
        if (! preg_match('/\{.*\}/s', $metin, $m)) {
            return null;
        }

        $json = json_decode($m[0], true);

        return is_array($json) ? $json : null;
    }

    // Yerel Ollama (internet ve günlük limit gerektirmez). Kapalıysa veya talimat çok uzunsa atlanır.
    private function ollama(string $prompt): ?string
    {
        $url   = rtrim((string) config('services.ollama.url'), '/');
        $model = config('services.ollama.model');

        if (! $url || ! $model) {
            return null;
        }

        // Küçük bağlam penceresinde talimatın başı kırpılmasın diye uzun talimatları buluta bırak
        $enFazla = (int) config('services.ollama.max_chars', 16000);
        if (mb_strlen($prompt) > $enFazla) {
            Log::info('LlmService Ollama atlandı: talimat çok uzun (' . mb_strlen($prompt) . ' karakter).');
            return null;
        }

        try {
            set_time_limit(400);

            $response = Http::connectTimeout(3)
                ->timeout(300)
                ->post($url . '/api/chat', [
                    'model'    => $model,
                    'stream'   => false,
                    'format'   => 'json',
                    'messages' => [['role' => 'user', 'content' => $prompt]],
                    'options'  => [
                        'temperature' => 0.1,
                        'num_ctx'     => (int) config('services.ollama.num_ctx', 8192),
                    ],
                ]);

            if (! $response->successful()) {
                Log::warning('LlmService Ollama hata: ' . $response->status() . ' ' . mb_substr($response->body(), 0, 300));
                return null;
            }

            $metin = (string) data_get($response->json(), 'message.content', '');
            if (trim($metin) === '') {
                return null;
            }

            $this->sonModel = 'ollama:' . $model;

            return $metin;
        } catch (\Throwable $e) {
            // Ollama çalışmıyorsa sessizce sıradaki sağlayıcıya geç
            Log::info('LlmService Ollama kullanılamadı: ' . $e->getMessage());
            return null;
        }
    }

    private function gemini(string $prompt): ?string
    {
        $key = config('services.gemini.key');
        if (! $key) {
            return null;
        }

        try {
            set_time_limit(240);

            $modeller = array_values(array_unique(array_filter([
                config('services.gemini.model'),
                // Ücretsiz kota her modelde ayrı sayılır: biri dolunca sıradaki denenir
                'gemini-3.5-flash-lite',
                'gemini-3.1-flash-lite',
                'gemini-3.8-flash',
                'gemini-flash-latest',
            ])));

            foreach ($modeller as $model) {
                for ($deneme = 1; $deneme <= 2; $deneme++) {
                    $response = Http::timeout(90)
                        ->withOptions(['verify' => ! app()->environment('local')])
                        ->withHeaders(['x-goog-api-key' => $key])
                        ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
                            'contents'         => [['parts' => [['text' => $prompt]]]],
                            'generationConfig' => ['temperature' => 0.1, 'responseMimeType' => 'application/json'],
                        ]);

                    if ($response->successful()) {
                        $parts = data_get($response->json(), 'candidates.0.content.parts', []);
                        $this->sonModel = 'gemini:' . $model;

                        return collect($parts)->pluck('text')->implode('');
                    }

                    Log::warning("LlmService Gemini hata ($model, deneme $deneme): " . $response->status() . ' ' . mb_substr($response->body(), 0, 300));

                    // Sadece yoğunlukta (503) kısa bekleyip tekrar dene
                    if ($response->status() === 503 && $deneme < 2) {
                        sleep(3);
                        continue;
                    }

                    // 429 (günlük limit), 404 vb.: sıradaki modele geç
                    break;
                }
            }
        } catch (\Throwable $e) {
            Log::warning('LlmService Gemini istisna: ' . $e->getMessage());
        }

        return null;
    }

    private function yedek(string $prompt): ?string
    {
        $url   = rtrim((string) config('services.yedek_llm.url'), '/');
        $key   = config('services.yedek_llm.key');
        $model = config('services.yedek_llm.model');

        if (! $url || ! $key || ! $model) {
            return null;
        }

        try {
            $response = Http::timeout(90)
                ->withOptions(['verify' => ! app()->environment('local')])
                ->withToken($key)
                ->post($url . '/chat/completions', [
                    'model'           => $model,
                    'temperature'     => 0.1,
                    'response_format' => ['type' => 'json_object'],
                    'messages'        => [['role' => 'user', 'content' => $prompt]],
                ]);

            if (! $response->successful()) {
                Log::warning('LlmService yedek hata: ' . $response->status() . ' ' . mb_substr($response->body(), 0, 300));
                return null;
            }

            $this->sonModel = 'yedek:' . $model;

            return (string) data_get($response->json(), 'choices.0.message.content', '');
        } catch (\Throwable $e) {
            Log::warning('LlmService yedek istisna: ' . $e->getMessage());
            return null;
        }
    }
}