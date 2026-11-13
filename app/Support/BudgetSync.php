<?php

namespace App\Support;

use App\Models\BudgetItem;
use App\Models\BudgetPayment;
use App\Models\Task;

/**
 * Ödeme kayıtlarından faaliyetlerin harcanan tutarını hesaplar ve tekrarlanan faturaları bulur.
 */
class BudgetSync
{
    // Faaliyete bağlı kalemlerde ödeme varsa faaliyetin harcanan tutarını ödemelerden (Ödendi) hesaplar.
    // Hiç ödeme yoksa elle girilmiş tutara dokunmaz ($bosSaSifirla true ise sıfırlar: son ödeme silindiğinde).
    public static function gorev(?int $taskId, bool $bosSaSifirla = false): void
    {
        if (! $taskId) {
            return;
        }

        $kalemler = BudgetItem::where('task_id', $taskId)->pluck('id');
        if ($kalemler->isEmpty()) {
            return;
        }

        $odemeVar = BudgetPayment::whereIn('budget_item_id', $kalemler)->exists();
        if (! $odemeVar && ! $bosSaSifirla) {
            return;
        }

        $toplam = (float) BudgetPayment::whereIn('budget_item_id', $kalemler)->where('status', 'Ödendi')->sum('amount');
        Task::where('id', $taskId)->update(['actual_spent' => $toplam]);
    }

    private static function sade(string $s): string
    {
        $s = mb_strtolower(str_replace(['İ', 'I'], ['i', 'ı'], $s), 'UTF-8');

        return trim(preg_replace('/[^\p{L}\p{N}]+/u', '', $s));
    }

    // Aynı satıcı ve fatura numarasına aynı anahtar verilir. Fatura numarası yoksa null.
    public static function anahtar(BudgetPayment $o): ?string
    {
        $no = self::sade((string) $o->invoice_no);
        if ($no === '') {
            return null;
        }

        return self::sade((string) $o->vendor) . '|' . $no;
    }

    // Bu ödemeyle aynı satıcı ve fatura numarasına sahip diğer kayıtlar
    public static function benzerler(BudgetPayment $o)
    {
        $anahtar = self::anahtar($o);
        if (! $anahtar) {
            return collect();
        }

        return BudgetPayment::where('id', '!=', $o->id)->whereNotNull('invoice_no')->get()
            ->filter(fn ($x) => self::anahtar($x) === $anahtar)->values();
    }
}