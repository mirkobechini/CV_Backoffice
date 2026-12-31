<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RecurringTaskSetting extends Model
{
    protected $fillable = ['group_id', 'task_key', 'enabled', 'period', 'due_days'];

    protected $casts = ['enabled' => 'boolean', 'due_days' => 'integer'];
}
