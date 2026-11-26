<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

// Yeni bir üye hesap oluşturduğunda yöneticilere bilgi verir (onay gerekmez)
class YeniKayitTalebi extends Notification
{
    public function __construct(public string $ad, public string $eposta)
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
            ->subject('UTSO Proje Yönetim Sistemi: Yeni üye kaydı')
            ->greeting('Merhaba ' . $notifiable->name . ',')
            ->line("{$this->ad} ({$this->eposta}) sisteme üye olarak kaydoldu.")
            ->action('Kullanıcılar sayfası', url('/admin/users'));
    }

    public function toArray($notifiable): array
    {
        return [
            'tur'        => 'kayit',
            'baslik'     => 'Yeni üye kaydı',
            'maddeler'   => ["{$this->ad} ({$this->eposta}) sisteme üye olarak kaydoldu."],
            'link'       => route('admin.users.index', [], false),
            'link_metin' => 'Kullanıcılar sayfasına git',
            'tarih'      => now()->toDateString(),
        ];
    }
}
