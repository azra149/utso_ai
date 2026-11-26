<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

// Bir üye ihtiyaç/problem bildirdiğinde personele haber verir
class YeniIhtiyacBildirimi extends Notification
{
    public function __construct(public string $baslik, public string $uye)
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
            ->subject('UTSO Proje Yönetim Sistemi: Yeni üye ihtiyaç bildirimi')
            ->greeting('Merhaba ' . $notifiable->name . ',')
            ->line("{$this->uye} yeni bir ihtiyaç bildirdi: {$this->baslik}")
            ->action('İhtiyaç havuzuna git', url('/admin/demands'));
    }

    public function toArray($notifiable): array
    {
        return [
            'tur'        => 'ihtiyac',
            'baslik'     => 'Yeni üye ihtiyaç bildirimi',
            'maddeler'   => ["{$this->baslik} (bildiren: {$this->uye})"],
            'link'       => route('admin.demands.index', [], false),
            'link_metin' => 'İhtiyaç & Talep Havuzu',
            'tarih'      => now()->toDateString(),
        ];
    }
}
