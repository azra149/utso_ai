<?php

namespace App\Console\Commands;

use App\Models\ExternalCall;
use Illuminate\Console\Command;

class ImportExternalCalls extends Command
{
    protected $signature = 'calls:import';

    protected $description = 'Python toplayıcının ürettiği calls.json dosyasını veritabanına aktarır';

    public function handle(): int
    {
        $path = storage_path('app/collector/calls.json');

        if (! is_file($path)) {
            $this->error('calls.json bulunamadı. Önce şunu çalıştırın: python collector/collect_calls.py');
            return self::FAILURE;
        }

        $items = json_decode(file_get_contents($path), true);

        if (! is_array($items)) {
            $this->error('calls.json okunamadı (bozuk dosya).');
            return self::FAILURE;
        }

        $yeni = 0;
        $guncellenen = 0;

        foreach ($items as $it) {
                        if (ExternalCall::cagriDegil($it['source'] ?? '', $it['title'] ?? '')) {
                continue;
            }
            $onceki = ExternalCall::where('uid', $it['uid'])->first();

            $kayit = ExternalCall::updateOrCreate(
                ['uid' => $it['uid']],
                [
                    'source'         => $it['source'],
                    'title'          => $it['title'],
                    'call_code'      => $it['call_code'] ?? null,
                    'url'            => $it['url'],
                    'raw_content'    => $it['raw_content'] ?? null,
                    'ai_summary'     => $it['ai_summary'] ?? $onceki?->ai_summary,
                    'ai_keywords'    => ! empty($it['ai_keywords']) ? implode(', ', $it['ai_keywords']) : $onceki?->ai_keywords,
                    'support_amount' => $it['support_amount'] ?? $onceki?->support_amount,
                    'eligible'       => $it['eligible'] ?? $onceki?->eligible,
                    'deadline'       => $it['deadline'] ?? $onceki?->deadline,
                    'published_at'   => $it['published_at'] ?? null,
                    'fetched_at'     => $it['fetched_at'] ?? now(),
                ]
            );

            $kayit->wasRecentlyCreated ? $yeni++ : $guncellenen++;
        }

        $this->info("Bitti: $yeni yeni çağrı eklendi, $guncellenen çağrı güncellendi.");

        return self::SUCCESS;
    }
}