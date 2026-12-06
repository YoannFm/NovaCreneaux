<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    /** Duree de conservation des entrees, adresse IP et navigateur compris (commande logs:purge et bouton du journal). */
    public const KEEP_DAYS = 180;

    public $timestamps  = false;
    protected $fillable = ['user_id', 'user_name', 'action', 'context', 'changes', 'ip_address', 'method', 'url', 'user_agent', 'created_at'];

    protected $casts = ['created_at' => 'datetime', 'changes' => 'array'];

    public function user()
    {
        return $this->belongsTo(User::class)->withDefault(['name' => 'Compte supprimé']);
    }
}
