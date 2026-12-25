<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PortalContent extends Model
{
    public const TURLER = ['hakkinda' => 'UTSO Hakkında', 'faaliyet' => 'Faaliyetlerimiz', 'proje' => 'Projeler',
        'partner' => 'Partnerler ve İş Ortakları', 'etkinlik' => 'Etkinlikler', 'duyuru' => 'Duyurular'];
    public const PARTNER_TURLERI = ['Proje ortağı', 'Protokol kurumu', 'Üye avantaj firması', 'Eğitim/etkinlik ortağı', 'Finansman/kurumsal destek ortağı'];
    public const DURUMLAR = ['taslak' => 'Taslak', 'yayinda' => 'Yayında', 'arsiv' => 'Arşiv'];

    protected $guarded = ['id'];

    protected $casts = ['start_date' => 'date', 'end_date' => 'date', 'checked_at' => 'date', 'approved_at' => 'datetime'];

    public function scopeYayinda($q)
    {
        return $q->where('status', 'yayinda');
    }
}
