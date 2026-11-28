<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Modele personnalise d'un document (voir App\Documents\DocumentDesigns : toujours lu et ecrit par lui). */
class DocumentDesign extends Model
{
    protected $primaryKey = 'type';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['type', 'design', 'updated_by'];
    protected $casts = ['design' => 'array'];
}
