<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Procurement extends Model
{
    use \App\Models\Concerns\Loglanir;
    public const METHODS = ['Doğrudan temin', 'Pazarlık usulü', 'Açık teklif / ihale', 'Fon sağlayıcının kuralları', 'Diğer'];

    public const STATUSES = ['Planlandı', 'Teklif toplanıyor', 'Sözleşme / sipariş', 'Teslim edildi', 'Ödendi', 'İptal'];

    protected $fillable = [
        'project_id', 'title', 'method', 'estimated_cost', 'offer_count', 'vendor',
        'contract_amount', 'planned_date', 'delivery_date', 'status', 'note',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }
}