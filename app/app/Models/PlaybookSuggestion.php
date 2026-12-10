<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** AI が出した手順書の直しの案。手順書そのものは人が画面で直す */
class PlaybookSuggestion extends Model
{
    protected $guarded = [];

    public const STATUSES = ['open' => '未対応', 'applied' => '直した', 'rejected' => '直さない'];

    public function playbook(): BelongsTo { return $this->belongsTo(Playbook::class); }
}
