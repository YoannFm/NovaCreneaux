<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Style general enregistre sous un nom (Admin > Modeles, menu Themes), reutilisable sur tous les documents de son genre. */
class DocumentTheme extends Model
{
    protected $fillable = ['name', 'kind', 'style'];
    protected $casts = ['style' => 'array'];
}
