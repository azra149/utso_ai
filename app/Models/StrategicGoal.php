<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StrategicGoal extends Model
{
    protected $fillable = ['code', 'objective', 'title'];

    public function projects()
    {
        return $this->hasMany(Project::class);
    }
}