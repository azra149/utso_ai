<?php

namespace App\Console\Commands;

use App\Models\Project;
use App\Models\StrategicGoal;
use Illuminate\Console\Command;

class LinkProjectGoals extends Command
{
    protected $signature = 'projects:link-goals {file=database/data/proje_hedef_eslesme.csv}';

    protected $description = 'CSV dosyasındaki eşleşmeye göre projeleri stratejik plan hedeflerine bağlar';

    public function handle(): int
    {
        $path = base_path($this->argument('file'));

        if (! is_file($path)) {
            $this->error('Dosya bulunamadı: ' . $path);
            return self::FAILURE;
        }

        $handle = fopen($path, 'r');
        $baslik = fgetcsv($handle, 0, ';');

        if (! $baslik) {
            $this->error('CSV dosyası boş.');
            return self::FAILURE;
        }

        // Excel'in eklediği BOM işaretini temizle, başlıkları sadeleştir
        $baslik[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $baslik[0]);
        $baslik = array_map('trim', $baslik);

        $hedefler = StrategicGoal::pluck('id', 'code')->all();

        if (empty($hedefler)) {
            $this->error('Stratejik hedef tablosu boş. Önce şunu çalıştırın: php artisan db:seed --class=StrategicGoalSeeder');
            fclose($handle);
            return self::FAILURE;
        }

        $guncellenen = 0;
        $zatenDolu = 0;
        $bos = 0;
        $bulunamayan = [];

        while (($satir = fgetcsv($handle, 0, ';')) !== false) {
            if (count($satir) !== count($baslik)) {
                continue;
            }

            $kayit = array_combine($baslik, $satir);
            $kod = trim((string) ($kayit['hedef_kodu'] ?? ''));
            $ad = trim((string) ($kayit['proje_basligi'] ?? ''));

            if ($kod === '' || $ad === '') {
                $bos++;
                continue;
            }

            if (! isset($hedefler[$kod])) {
                $this->warn('Bilinmeyen hedef kodu: ' . $kod . ' (' . mb_substr($ad, 0, 50) . ')');
                continue;
            }

            $proje = Project::whereRaw('TRIM(title) = ?', [$ad])->first();

            if (! $proje) {
                $bulunamayan[] = $ad;
                continue;
            }

            // Elle seçilmiş bir hedefi ezmeyelim
            if ($proje->strategic_goal_id) {
                $zatenDolu++;
                continue;
            }

            $proje->strategic_goal_id = $hedefler[$kod];
            $proje->save();
            $guncellenen++;
        }

        fclose($handle);

        $this->info('Hedefe bağlanan proje : ' . $guncellenen);
        $this->line('Zaten hedefi dolu     : ' . $zatenDolu);
        $this->line('Hedef kodu boş (atlandı): ' . $bos);

        if ($bulunamayan) {
            $this->warn('Veritabanında bulunamayan proje başlığı: ' . count($bulunamayan));
            foreach (array_slice($bulunamayan, 0, 10) as $b) {
                $this->line('  - ' . mb_substr($b, 0, 80));
            }
        }

        return self::SUCCESS;
    }
}