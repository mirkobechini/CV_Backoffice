<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RecurringTaskCheck extends Model
{
    protected $fillable = ['group_id', 'task_key', 'vehicle_id', 'period_start', 'user_id'];

    protected $casts = ['period_start' => 'date:Y-m-d'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
