<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BudgetPayment extends Model
{
    use \App\Models\Concerns\Loglanir;
    public const STATUSES = ['Ödendi', 'Bekliyor'];

    protected $fillable = [
        'budget_item_id', 'project_id', 'invoice_no', 'invoice_date', 'vendor',
        'amount', 'payment_date', 'status', 'document_note',
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'payment_date' => 'date',
    ];

    public function item()
    {
        return $this->belongsTo(BudgetItem::class, 'budget_item_id');
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }
}