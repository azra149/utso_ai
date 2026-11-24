<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectPartner extends Model
{
    use \App\Models\Concerns\Loglanir;
    public const ROLES = ['Koordinatör', 'Ortak', 'İlişkili ortak', 'Hizmet sağlayıcı'];

    // Word'deki ortaklık iş akışı
    public const STATUSES = ['Aday', 'İlk temas', 'Konsept paylaşıldı', 'Profil alındı', 'Değerlendirildi', 'Teyit edildi', 'Ayrıldı'];

    public const DOC_STATUSES = ['Eksik', 'Kısmen', 'Tamam'];

    protected $fillable = [
        'project_id', 'partner_id', 'role', 'work_packages', 'budget_share',
        'status', 'documents_status', 'note',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function partner()
    {
        return $this->belongsTo(Partner::class);
    }
}