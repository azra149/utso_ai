<?php

namespace App\Console\Commands;

use App\Models\Project;
use Illuminate\Console\Command;

class ImportProjects extends Command
{
    protected $signature = 'projects:import {file=database/data/fr94_projeler.csv}';

    protected $description = 'FR94 çizelgesinden temizlenmiş projeleri içeri aktarır';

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

        $yeni = 0;
        $guncellenen = 0;

        while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
            if (count($row) !== count($header)) {
                continue;
            }

            $d = array_combine($header, $row);
            $d = array_map(fn ($v) => $v === '' ? null : $v, $d);

            // Aynı başlık + kod varsa tekrar eklemez, günceller
            $proje = Project::updateOrCreate(
                ['title' => $d['title'], 'code' => $d['code']],
                [
                    'manager'       => $d['manager'] ?? 'Belirtilmemiş',
                    'program'       => $d['program'] ?? 'Belirtilmemiş',
                    'budget'        => $d['budget'] ?? 0,
                    'currency'      => $d['currency'] ?? 'TRY',
                    'stage'         => $d['stage'],
                    'role'          => $d['role'],
                    'partners'      => $d['partners'],
                    'start_date'    => $d['start_date'],
                    'end_date'      => $d['end_date'],
                    'contract_date' => $d['contract_date'],
                    'description'   => $d['description'],
                ]
            );

            $proje->wasRecentlyCreated ? $yeni++ : $guncellenen++;
        }

        fclose($handle);

        $this->info("Bitti: $yeni yeni proje eklendi, $guncellenen proje güncellendi.");

        return self::SUCCESS;
    }
}