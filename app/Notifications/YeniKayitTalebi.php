<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class YeniKayitTalebi extends Notification
{
    public function __construct(public string $ad, public string $eposta)
    {
    }

    public function via($notifiable): array
    {
        $eposta = filter_var(env('UYARI_EPOSTA', false), FILTER_VALIDATE_BOOLEAN);

        return $eposta ? ['database', 'mail'] : ['database'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('UTSO Proje Yönetim Sistemi: Yeni kayıt talebi')
            ->greeting('Merhaba ' . $notifiable->name . ',')
            ->line("{$this->ad} ({$this->eposta}) sisteme kayıt oldu ve rol atanmasını bekliyor.")
            ->action('Kullanıcılar sayfası', url('/admin/users'));
    }

    public function toArray($notifiable): array
    {
        return [
            'tur'        => 'kayit',
            'baslik'     => 'Yeni kayıt talebi',
            'maddeler'   => ["{$this->ad} ({$this->eposta}) sisteme kayıt oldu ve rol atanmasını bekliyor."],
            'link'       => route('admin.users.index', [], false),
            'link_metin' => 'Kullanıcılar sayfasına git',
            'tarih'      => now()->toDateString(),
        ];
    }
}
