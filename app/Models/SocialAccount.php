<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Lien entre un compte du site et un compte chez un fournisseur externe (Google, Microsoft, Discord, GitHub).
 * `provider_id` est l'identifiant stable du compte chez le fournisseur : la personne retrouve le meme compte
 * du site meme si son adresse e-mail change (Services\Social\SocialLogin).
 */
class SocialAccount extends Model
{
    protected $fillable = ['user_id', 'provider', 'provider_id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
