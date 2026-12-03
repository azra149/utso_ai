<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectContract extends Model
{
    public const KINDS = ['Hibe Sözleşmesi', 'Ek Protokol', 'Süre Uzatımı', 'Bütçe Değişikliği', 'Diğer'];

    public const STATUSES = ['Taslak', 'İmzalandı', 'Yürürlükte', 'Tamamlandı', 'Feshedildi'];

    protected $fillable = [
        'project_id', 'kind', 'reference_no', 'signed_date', 'start_date', 'end_date',
        'amount', 'status', 'note',
    ];

    protected $casts = [
        'signed_date' => 'date',
        'start_date'  => 'date',
        'end_date'    => 'date',
        'amount'      => 'decimal:2',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }
}