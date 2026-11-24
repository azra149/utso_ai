<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkPackage extends Model
{
    use \App\Models\Concerns\Loglanir;
    protected $fillable = ['project_id', 'code', 'title', 'description', 'lead', 'start_date', 'end_date'];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function tasks()
    {
        return $this->hasMany(Task::class, 'work_package_id');
    }
}