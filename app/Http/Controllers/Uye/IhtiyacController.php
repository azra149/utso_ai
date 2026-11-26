<?php

namespace App\Http\Controllers\Uye;

use App\Http\Controllers\Controller;
use App\Models\Demand;
use App\Models\User;
use App\Notifications\YeniIhtiyacBildirimi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;

/**
 * Üyenin kendi ihtiyaç / problem bildirimleri.
 * Her işlem yalnızca giriş yapan üyenin KENDİ kayıtlarında yapılır.
 */
class IhtiyacController extends Controller
{
    private const ONEKI = 'Üye başvurusu: ';

    private function kurallar(): array
    {
        return [
            'title'           => 'required|string|min:5|max:255',
            'firma'           => 'nullable|string|max:150',
            'sector'          => 'required|string|max:255',
            'target_group'    => 'nullable|string|max:255',
            'priority'        => 'required|in:Düşük,Orta,Yüksek',
            'description'     => 'required|string|min:20|max:3000',
            'expected_impact' => 'nullable|string|max:2000',
        ];
    }

    private function mesajlar(): array
    {
        return [
            'title.required'       => 'Lütfen sorunu ya da ihtiyacı kısa bir başlıkla yazın.',
            'title.min'            => 'Başlık en az 5 karakter olmalı.',
            'sector.required'      => 'Lütfen sektörünüzü yazın.',
            'priority.required'    => 'Lütfen aciliyet düzeyini seçin.',
            'priority.in'          => 'Aciliyet düzeyi geçersiz.',
            'description.required' => 'Lütfen sorunu birkaç cümleyle anlatın.',
            'description.min'      => 'Açıklama en az 20 karakter olmalı; biraz daha ayrıntı verin.',
        ];
    }

    // Kaydın sahibi değilse varlığını bile belli etme
    private function sahibi(Request $request, Demand $demand): void
    {
        abort_unless((int) $demand->user_id === (int) $request->user()->id, 404);
    }

    private function duzenlenebilir(Demand $demand): bool
    {
        return in_array($demand->status, ['Beklemede', 'Revizyon'], true);
    }

    private function kaynak(User $kullanici, ?string $firma): string
    {
        return mb_substr(self::ONEKI . (filled($firma) ? trim($firma) : $kullanici->name), 0, 255);
    }

    // Formda gösterilecek firma adı (kaynak alanından geri çıkarılır)
    private function firmaAdi(Demand $demand, User $kullanici): string
    {
        $ad = trim(str_replace(self::ONEKI, '', (string) $demand->source));

        return $ad === $kullanici->name ? '' : $ad;
    }

    public function index(Request $request)
    {
        $ihtiyaclar = Demand::where('user_id', $request->user()->id)->latest()->paginate(15);

        return view('uye.ihtiyac.index', compact('ihtiyaclar'));
    }

    public function create()
    {
        return view('uye.ihtiyac.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $veri = $request->validate($this->kurallar(), $this->mesajlar());
        $kullanici = $request->user();

        // Kötüye kullanımı önlemek için: incelenmeyi bekleyen en fazla 10 bildirim
        if (Demand::where('user_id', $kullanici->id)->where('status', 'Beklemede')->count() >= 10) {
            return back()->withInput()->withErrors([
                'title' => 'İnceleme bekleyen 10 bildiriminiz var. Yenisini göndermeden önce bunların değerlendirilmesini bekleyin.',
            ]);
        }

        $ihtiyac = Demand::create([
            'user_id'         => $kullanici->id,
            'title'           => $veri['title'],
            'source'          => $this->kaynak($kullanici, $veri['firma'] ?? null),
            'sector'          => $veri['sector'],
            'target_group'    => filled($veri['target_group'] ?? null) ? $veri['target_group'] : 'Belirtilmedi',
            'priority'        => $veri['priority'],
            'description'     => $veri['description'],
            'expected_impact' => $veri['expected_impact'] ?? null,
            'status'          => 'Beklemede',
        ]);

        // Personele haber ver (başarısız olsa da kayıt tamamlanır)
        try {
            Notification::send(
                User::role(['super-admin', 'yonetici', 'uzman'])->get(),
                new YeniIhtiyacBildirimi($ihtiyac->title, $kullanici->name)
            );
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->route('uye.ihtiyac.index')->with('success', 'Bildiriminiz alındı. Proje Departmanı en kısa sürede inceleyecek.');
    }

    public function edit(Request $request, Demand $demand)
    {
        $this->sahibi($request, $demand);

        if (! $this->duzenlenebilir($demand)) {
            return redirect()->route('uye.ihtiyac.index')->with('error', 'Değerlendirilmiş bir bildirim değiştirilemez. Yeni bir bildirim oluşturabilirsiniz.');
        }

        return view('uye.ihtiyac.edit', [
            'demand' => $demand,
            'firma'  => $this->firmaAdi($demand, $request->user()),
        ]);
    }

    public function update(Request $request, Demand $demand): RedirectResponse
    {
        $this->sahibi($request, $demand);

        if (! $this->duzenlenebilir($demand)) {
            return redirect()->route('uye.ihtiyac.index')->with('error', 'Değerlendirilmiş bir bildirim değiştirilemez.');
        }

        $veri = $request->validate($this->kurallar(), $this->mesajlar());

        $demand->update([
            'title'           => $veri['title'],
            'source'          => $this->kaynak($request->user(), $veri['firma'] ?? null),
            'sector'          => $veri['sector'],
            'target_group'    => filled($veri['target_group'] ?? null) ? $veri['target_group'] : 'Belirtilmedi',
            'priority'        => $veri['priority'],
            'description'     => $veri['description'],
            'expected_impact' => $veri['expected_impact'] ?? null,
            // Ek bilgi istenmişse güncelleme, kaydı yeniden incelemeye gönderir
            'status'          => 'Beklemede',
        ]);

        return redirect()->route('uye.ihtiyac.index')->with('success', 'Bildiriminiz güncellendi.');
    }

    public function destroy(Request $request, Demand $demand): RedirectResponse
    {
        $this->sahibi($request, $demand);

        if ($demand->status !== 'Beklemede') {
            return redirect()->route('uye.ihtiyac.index')->with('error', 'Yalnızca incelemeye alınmamış bildirimler silinebilir.');
        }

        $demand->delete();

        return redirect()->route('uye.ihtiyac.index')->with('success', 'Bildirim silindi.');
    }
}
