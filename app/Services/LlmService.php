<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Tüm yapay zeka ajanlarının ortak kullandığı servis.
 * Talimatı önce Gemini'ye, olmazsa yedek sağlayıcıya (Groq vb.) gönderir.
 */
class LlmService
{
    /** Son başarılı cevabı hangi modelin verdiği (analiz kaydına yazılır) */
    public ?string $sonModel = null;

    /**
     * Talimatı gönderir, cevabı JSON olarak çözüp dizi döndürür.
     * Hiçbir sağlayıcı cevap vermezse veya cevap JSON değilse null döner.
     */
    public function json(string $prompt): ?array
    {
        $this->sonModel = null;

        $metin = $this->gemini($prompt);
        if ($metin === null) {
            $metin = $this->yedek($prompt);
        }
        if ($metin === null) {
            return null;
        }

        $sonuc = $this->jsonCikar($metin);
        if ($sonuc === null) {
            Log::warning('LlmService: cevap JSON olarak çözülemedi. Model: ' . $this->sonModel);
        }

        return $sonuc;
    }

    private function jsonCikar(string $metin): ?array
    {
        if (! preg_match('/\{.*\}/s', $metin, $m)) {
            return null;
        }

        $json = json_decode($m[0], true);

        return is_array($json) ? $json : null;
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