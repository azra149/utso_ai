<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

// Yeni bir üye hesap oluşturduğunda yöneticilere bilgi verir (onay gerekmez)
class YeniKayitTalebi extends Notification
{
    public function __construct(public string $ad, public string $eposta, public string $tur = 'uye')
    {
    }

    public function via($notifiable): array
    {
        $eposta = filter_var(config('services.uyari_eposta'), FILTER_VALIDATE_BOOLEAN);

        return $eposta ? ['database', 'mail'] : ['database'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->tur === 'calisan' ? 'UTSO Proje Yönetim Sistemi: Çalışan başvurusu onayınızı bekliyor' : 'UTSO Proje Yönetim Sistemi: Yeni üye kaydı')
            ->greeting('Merhaba ' . $notifiable->name . ',')
            ->line($this->metin())
            ->action('Kullanıcılar sayfası', url('/admin/users'));
    }

    public function toArray($notifiable): array
    {
        return [
            'tur'        => 'kayit',
            'baslik'     => $this->tur === 'calisan' ? 'Çalışan başvurusu onay bekliyor' : 'Yeni üye kaydı',
            'maddeler'   => [$this->metin()],
            'link'       => route('admin.users.index', [], false),
            'link_metin' => 'Kullanıcılar sayfasına git',
            'tarih'      => now()->toDateString(),
        ];
    }

    private function metin(): string
    {
        return match ($this->tur) {
            'calisan' => "{$this->ad} ({$this->eposta}) UTSO çalışanı olarak başvurdu. Kullanıcılar sayfasından rol vererek onaylayabilirsiniz.",
            'misafir' => "{$this->ad} ({$this->eposta}) misafir olarak kaydoldu.",
            default   => "{$this->ad} ({$this->eposta}) UTSO üyesi olarak kaydoldu.",
        };
    }
}
