<?php

namespace App\Console\Commands;

use App\Models\Partner;
use App\Models\Project;
use App\Models\ProjectPartner;
use Illuminate\Console\Command;

class ImportPartners extends Command
{
    protected $signature = 'partners:import {file=database/data/fr94_ortaklar.csv}';

    protected $description = 'FR94 çizelgesinden temizlenmiş ortak kuruluşları içeri aktarır';

    public function handle(): int
    {
        $path = base_path($this->argument('file'));

        if (! is_file($path)) {
            $this->error("Dosya bulunamadı: $path");
            return self::FAILURE;
        }

        $handle = fopen($path, 'r');
        $header = fgetcsv($handle, 0, ',', '"', '');
        $header[0] = ltrim($header[0], "\xEF\xBB\xBF");

        $yeniKurum = 0;
        $yeniAtama = 0;
        $projeYok = 0;

        while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
            if (count($row) !== count($header)) {
                continue;
            }

            $d = array_combine($header, $row);

            $proje = Project::where('title', $d['project_title'])
                ->when(
                    $d['project_code'] !== '',
                    fn ($q) => $q->where('code', $d['project_code']),
                    fn ($q) => $q->whereNull('code')
                )
                ->first();

            if (! $proje) {
                $projeYok++;
                continue;
            }

            $ortak = Partner::firstOrCreate(
                ['name' => $d['partner_name']],
                ['country' => $d['country'] ?: null, 'org_type' => $d['org_type'] ?: null]
            );
            if ($ortak->wasRecentlyCreated) {
                $yeniKurum++;
            }

            // Biten veya reddedilen projelerde belge işi kalmamış sayılır
            $belge = in_array($proje->stage, ['Tamamlandı', 'Red']) ? 'Tamam' : 'Eksik';

            $atama = ProjectPartner::firstOrCreate(
                ['project_id' => $proje->id, 'partner_id' => $ortak->id],
                [
                    'role'             => 'Ortak',
                    'status'           => 'Teyit edildi',
                    'documents_status' => $belge,
                    'note'             => "FR94'ten aktarıldı.",
                ]
            );
            if ($atama->wasRecentlyCreated) {
                $yeniAtama++;
            }
        }

        fclose($handle);

        $this->info("Bitti: $yeniKurum yeni kurum, $yeniAtama yeni ortaklık kaydı eklendi.");
        if ($projeYok) {
            $this->warn("$projeYok satırdaki proje veritabanında bulunamadı, atlandı.");
        }

        return self::SUCCESS;
    }
}