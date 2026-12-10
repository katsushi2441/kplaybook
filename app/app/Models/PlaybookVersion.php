<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** 手順書の版（直したあとの全文と、なぜ直したか）。書き換えない */
class PlaybookVersion extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['snapshot' => 'array', 'created_at' => 'datetime'];

    public function playbook(): BelongsTo { return $this->belongsTo(Playbook::class); }
}
