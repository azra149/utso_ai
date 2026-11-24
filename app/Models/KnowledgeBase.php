<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KnowledgeBase extends Model
{
    use \App\Models\Concerns\Loglanir;
    protected $fillable = [
        'title',
        'category',
        'author',
        'file_path',
        'description',
        'project_id',
        'task_id',
        'folder',
        'doc_date',
    ];

    protected $casts = [
        'doc_date' => 'date',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function task()
    {
        return $this->belongsTo(Task::class);
    }
}