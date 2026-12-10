<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** 行ごとのしるし。書き換えずに足していく（同じ行の最後のしるしが今の状態） */
class PlaybookCheck extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['at' => 'datetime'];

    public function run(): BelongsTo { return $this->belongsTo(PlaybookRun::class, 'run_id'); }
}
