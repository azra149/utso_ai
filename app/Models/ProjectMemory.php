<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectMemory extends Model
{
    public const SERVICE_STATUSES = ['Planlanmadı', 'Planlandı', 'Başladı', 'Sürekli hizmet', 'Vazgeçildi'];

    protected $fillable = [
        'project_id', 'achievements', 'problems', 'lessons', 'experts', 'training_materials', 'new_ideas', 'sample_documents',
        'service_status', 'service_name', 'service_start', 'service_note',
    ];

    protected $casts = ['service_start' => 'date'];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }
}
