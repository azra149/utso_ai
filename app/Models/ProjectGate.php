<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectGate extends Model
{
    use \App\Models\Concerns\Loglanir;
    protected $fillable = ['project_id', 'gate', 'items', 'status', 'note', 'approved_by', 'approved_at'];

    protected $casts = [
        'items'       => 'array',
        'approved_at' => 'datetime',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }
}