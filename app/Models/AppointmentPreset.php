<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppointmentPreset extends Model
{
    protected $fillable = ['name', 'activity_type', 'provider_id', 'cost', 'notes', 'same_day_return', 'sort_order'];

    protected $casts = ['cost' => 'decimal:2', 'same_day_return' => 'boolean', 'sort_order' => 'integer'];

    public function provider()
    {
        return $this->belongsTo(Provider::class);
    }

    public function scopeOrdered($q)
    {
        return $q->orderBy('sort_order')->orderBy('name');
    }
}
