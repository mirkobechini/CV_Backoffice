<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SyncTombstone extends Model
{
    public $timestamps = false;

    protected $fillable = ['resource', 'record_id', 'group_id'];

    protected $casts = ['created_at' => 'datetime'];
}
