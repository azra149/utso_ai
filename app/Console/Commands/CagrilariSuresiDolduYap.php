<?php

namespace App\Console\Commands;

use App\Models\FundingCall;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class CagrilariSuresiDolduYap extends Command
{
    protected $signature = 'cagrilar:suresi-doldu';

    protected $description = 'Son başvuru tarihi geçen açık çağrıları süresi doldu olarak işaretler';

    public function handle(): int
    {
        $bugun = Carbon::today()->toDateString();

        $etkilenen = FundingCall::whereIn('status', ['Açık', 'Yakında'])
            ->whereNotNull('deadline')
            ->whereDate('deadline', '<', $bugun)
            ->update(['status' => 'Süresi Doldu']);

        $this->info($etkilenen . ' çağrı süresi doldu olarak güncellendi.');

        return self::SUCCESS;
    }
}
