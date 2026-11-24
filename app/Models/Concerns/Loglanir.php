<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;

/**
 * Bir modelin içine "use \App\Models\Concerns\Loglanir;" yazılırsa,
 * o modelde kayıt oluşturma / değiştirme / silme "İşlem Geçmişi"ne yazılır.
 * Bir hata olursa uygulamayı asla durdurmaz.
 */
trait Loglanir
{
    public static function bootLoglanir(): void
    {
        static::created(function ($model) {
            $model->islemYaz('olusturuldu');
        });

        static::updated(function ($model) {
            $degisen = Arr::except($model->getChanges(), ['updated_at', 'password', 'remember_token']);

            if (empty($degisen)) {
                return;
            }

            $detay = [];
            foreach ($degisen as $alan => $yeni) {
                $detay[$alan] = [
                    'onceki'  => $model->degerKisalt($model->getOriginal($alan)),
                    'sonraki' => $model->degerKisalt($yeni),
                ];
            }

            $model->islemYaz('guncellendi', $detay);
        });

        static::deleted(function ($model) {
            $model->islemYaz('silindi');
        });
    }

    public function islemYaz(string $islem, array $detay = []): void
    {
        try {
            // Terminalden çalışan toplu aktarımlar (kullanıcı yoksa) kayda geçmez
            if (app()->runningInConsole() && ! Auth::check()) {
                return;
            }

            $etiket = null;
            $alanlar = $this->getAttributes();
            foreach (['title', 'name', 'project_title', 'invoice_no'] as $alan) {
                if (! empty($alanlar[$alan])) {
                    $etiket = $alanlar[$alan];
                    break;
                }
            }

            ActivityLog::create([
                'user_id'    => Auth::id(),
                'user_name'  => optional(Auth::user())->name ?? 'Sistem',
                'action'     => $islem,
                'model_type' => class_basename($this),
                'model_id'   => $this->getKey(),
                'label'      => $etiket ? mb_substr((string) $etiket, 0, 190) : null,
                'detay'      => $detay ?: null,
                'ip'         => request()->ip(),
            ]);
        } catch (\Throwable $e) {
            // İşlem geçmişi yazılamasa bile asıl işlem bozulmasın
        }
    }

    public function degerKisalt($deger)
    {
        if ($deger === null) {
            return null;
        }

        if ($deger instanceof \DateTimeInterface) {
            return $deger->format('Y-m-d H:i');
        }

        if (is_array($deger) || is_object($deger)) {
            $deger = json_encode($deger, JSON_UNESCAPED_UNICODE);
        }

        return mb_substr((string) $deger, 0, 200);
    }
}
