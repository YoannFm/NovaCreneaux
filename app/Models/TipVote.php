<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Vote d'un compte sur une astuce (pouce en haut ou en bas). Voir App\Plugins\TipVotes. */
class TipVote extends Model
{
    public const UP = 1;
    public const DOWN = -1;

    protected $fillable = ['user_id', 'tip_key', 'value'];

    protected $casts = ['value' => 'integer'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
