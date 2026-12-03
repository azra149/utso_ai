<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// UTSO otomatik görevler (zamanlayıcı çalışıyorsa): çağrılar her gün 06:00, uyarılar her gün 08:00
\Illuminate\Support\Facades\Schedule::command('calls:guncelle')->dailyAt('06:00')->withoutOverlapping();
\Illuminate\Support\Facades\Schedule::command('uyari:gonder')->dailyAt('08:00');
\Illuminate\Support\Facades\Schedule::command('cagrilar:suresi-doldu')->dailyAt('00:05')->withoutOverlapping();