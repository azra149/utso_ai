<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class GunlukUyari extends Notification
{
    public function __construct(public array $maddeler, public string $baslik = 'Günlük uyarı özeti')
    {
    }

    public function via($notifiable): array
    {
        // .env içinde UYARI_EPOSTA=true yazılırsa e-posta da gönderilir
        $eposta = filter_var(config('services.uyari_eposta'), FILTER_VALIDATE_BOOLEAN);

        return $eposta ? ['database', 'mail'] : ['database'];
    }

    public function toMail($notifiable): MailMessage
    {
        $mesaj = (new MailMessage)
            ->subject('UTSO Proje Yönetim Sistemi: ' . $this->baslik)
            ->greeting('Merhaba ' . $notifiable->name . ',');

        foreach ($this->maddeler as $madde) {
            $mesaj->line('• ' . $madde);
        }

        return $mesaj->action('Sisteme git', url('/admin/dashboard'));
    }

    public function toArray($notifiable): array
    {
        return [
            'baslik'   => $this->baslik,
            'maddeler' => $this->maddeler,
            'tarih'    => now()->toDateString(),
        ];
    }
}
