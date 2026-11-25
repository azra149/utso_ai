<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class LlmTest extends Command
{
    protected $signature = 'llm:test';

    protected $description = 'Yapay zekâ sağlayıcılarını (Ollama, Gemini, Groq) tek tek dener ve hangisinin çalıştığını söyler';

    public function handle(): int
    {
        $satirlar = [
            $this->ollama(),
            $this->gemini(),
            $this->yedek(),
        ];

        $this->table(['Sağlayıcı', 'Durum', 'Açıklama'], $satirlar);

        $calisan = collect($satirlar)->contains(fn ($s) => $s[1] === 'ÇALIŞIYOR');

        if ($calisan) {
            $this->info('En az bir sağlayıcı çalışıyor: özetleme yapılabilir. (php artisan calls:summarize --limit=40)');

            return self::SUCCESS;
        }

        $this->error('Hiçbir sağlayıcı çalışmıyor, özetleme şimdilik yapılamaz.');
        $this->line('En kolay çözüm: Ollama uygulamasını açın (günlük limiti yoktur), sonra bu komutu tekrar çalıştırın.');

        return self::FAILURE;
    }

    private function ollama(): array
    {
        $url = rtrim((string) config('services.ollama.url'), '/');
        $model = trim((string) config('services.ollama.model'));

        if ($url === '') {
            return ['Ollama (yerel)', 'AYARSIZ', '.env dosyasında OLLAMA_URL yok.'];
        }

        try {
            $r = Http::connectTimeout(3)->timeout(8)->get($url . '/api/tags');

            if (! $r->successful()) {
                return ['Ollama (yerel)', 'HATA', 'Cevap kodu: ' . $r->status()];
            }

            $adlar = collect($r->json('models', []))->pluck('name')->all();
            $var = collect($adlar)->contains(fn ($a) => str_starts_with((string) $a, $model));

            return $var
                ? ['Ollama (yerel)', 'ÇALIŞIYOR', "Model hazır: {$model}"]
                : ['Ollama (yerel)', 'MODEL YOK', 'Yüklü modeller: ' . (implode(', ', $adlar) ?: '(hiç yok)') . ". Yüklemek için terminalde: ollama pull {$model}"];
        } catch (\Throwable $e) {
            return ['Ollama (yerel)', 'KAPALI', 'Ollama uygulaması çalışmıyor. Başlat menüsünden "Ollama"yı açın.'];
        }
    }

    private function gemini(): array
    {
        $key = config('services.gemini.key');
        $model = trim((string) config('services.gemini.model')) ?: 'gemini-flash-latest';

        if (! $key) {
            return ['Gemini', 'AYARSIZ', '.env dosyasında GEMINI_API_KEY yok.'];
        }

        try {
            $r = Http::timeout(30)
                ->withOptions(['verify' => ! app()->environment('local')])
                ->withHeaders(['x-goog-api-key' => $key])
                ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
                    'contents' => [['parts' => [['text' => 'Sadece "tamam" yaz.']]]],
                ]);

            return $this->degerlendir('Gemini', $r, "Model: {$model}");
        } catch (\Throwable $e) {
            return ['Gemini', 'ULAŞILAMADI', mb_substr($e->getMessage(), 0, 140)];
        }
    }

    private function yedek(): array
    {
        $url = rtrim((string) config('services.yedek_llm.url'), '/');
        $key = config('services.yedek_llm.key');
        $model = trim((string) config('services.yedek_llm.model'));

        if (! $url || ! $key || ! $model) {
            return ['Yedek (Groq)', 'AYARSIZ', '.env dosyasında YEDEK_LLM_URL, YEDEK_LLM_KEY veya YEDEK_LLM_MODEL eksik.'];
        }

        try {
            $r = Http::timeout(30)
                ->withOptions(['verify' => ! app()->environment('local')])
                ->withToken($key)
                ->post($url . '/chat/completions', [
                    'model'      => $model,
                    'max_tokens' => 20,
                    'messages'   => [['role' => 'user', 'content' => 'Sadece "tamam" yaz.']],
                ]);

            return $this->degerlendir('Yedek (Groq)', $r, "Model: {$model}");
        } catch (\Throwable $e) {
            return ['Yedek (Groq)', 'ULAŞILAMADI', mb_substr($e->getMessage(), 0, 140)];
        }
    }

    private function degerlendir(string $ad, $r, string $bilgi): array
    {
        if ($r->successful()) {
            return [$ad, 'ÇALIŞIYOR', $bilgi];
        }

        $mesaj = mb_substr(preg_replace('/\s+/u', ' ', (string) data_get($r->json(), 'error.message', $r->body())), 0, 150);

        return match (true) {
            $r->status() === 429                       => [$ad, 'LİMİT DOLU', "Kota/dakika limiti doldu; bir süre bekleyin ya da yarın deneyin. ({$mesaj})"],
            $r->status() === 404                       => [$ad, 'MODEL BULUNAMADI', ".env içindeki model adını kontrol edin. ({$mesaj})"],
            in_array($r->status(), [400, 401, 403], true) => [$ad, 'ANAHTAR/İSTEK HATASI', "Anahtar geçersiz ya da yetkisiz olabilir. ({$mesaj})"],
            default                                    => [$ad, 'HATA ' . $r->status(), $mesaj],
        };
    }
}
