<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Services\ActivityLogger;
use App\Support\Permission;
use App\Support\QueryFilters;
use Illuminate\Http\Request;

class LogController extends Controller
{
    public function index(Request $request)
    {
        // Filtres de l'adresse : un filtre invalide est ignore (QueryFilters), jamais d'erreur 500 ni de redirection
        $filters = QueryFilters::valid($request, [
            'user'   => 'string|max:100',
            'from'   => 'date_format:Y-m-d',
            'to'     => 'date_format:Y-m-d',
            'action' => 'string|max:150',
            'ip'     => 'ip',
        ]);
        $query = ActivityLog::with('user')->orderByDesc('created_at');

        if ($search = $filters['user'] ?? null) {
            $query->where('user_name', 'like', "%{$search}%");
        }
        if ($from = $filters['from'] ?? null) {
            $query->whereDate('created_at', '>=', $from);
        }
        if ($to = $filters['to'] ?? null) {
            $query->whereDate('created_at', '<=', $to);
        }
        if ($action = $filters['action'] ?? null) {
            $query->where('action', $action);
        }
        if ($ip = $filters['ip'] ?? null) {
            $query->where('ip_address', $ip);
        }

        $logs     = $query->paginate(50)->withQueryString();
        $oldCount = ActivityLog::where('created_at', '<', now()->subDays(ActivityLog::KEEP_DAYS))->count();
        $actions  = ActivityLog::distinct()->orderBy('action')->pluck('action');
        // Nom cliquable vers la fiche du compte, seulement si on peut l'ouvrir
        $staff = $request->user();
        $canOpen = fn (ActivityLog $log) => $log->user->exists && $staff->hasPermission(Permission::USERS) && $staff->canManage($log->user);

        return view('admin.logs.index', compact('logs', 'oldCount', 'actions', 'filters', 'canOpen'));
    }

    public function purge()
    {
        $days = ActivityLog::KEEP_DAYS;
        $deleted = ActivityLog::where('created_at', '<', now()->subDays($days))->delete();
        // Inscrit apres la purge : cette entree, recente, reste
        ActivityLogger::log('Journal purgé', "{$deleted} entrée(s) de plus de {$days} jours supprimée(s)");
        return back()->with('success', "{$deleted} entrée(s) de plus de {$days} jours supprimée(s).");
    }
}
