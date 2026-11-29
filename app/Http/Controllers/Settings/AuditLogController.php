<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    /**
     * Authorize access for admin / staff only.
     */
    protected function authorizeAdmin(Request $request): void
    {
        if ($request->user()?->isMahasiswa()) {
            abort(403, 'Akses ditolak. Log audit keamanan hanya dapat diakses oleh administrator / pejabat.');
        }
    }

    /**
     * Display centralized security & TTE audit trail logs.
     */
    public function index(Request $request): Response
    {
        $this->authorizeAdmin($request);

        $search = $request->query('search');
        $action = $request->query('action', 'all');
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');

        $query = AuditLog::query()->with([
            'user:id,name,email,role',
            'document:id,uuid,title,verification_token',
        ]);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%")
                    ->orWhere('action', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))
                    ->orWhereHas('document', fn ($d) => $d->where('title', 'like', "%{$search}%"));
            });
        }

        if ($action && $action !== 'all') {
            $query->where('action', $action);
        }

        if ($dateFrom) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        if ($dateTo) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        $logs = $query->latest()->paginate(20)->withQueryString();

        $counts = AuditLog::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN DATE(created_at) = ? THEN 1 ELSE 0 END) as today', [now()->toDateString()])
            ->selectRaw("SUM(CASE WHEN action LIKE '%sign%' THEN 1 ELSE 0 END) as signings")
            ->selectRaw("SUM(CASE WHEN action LIKE '%verif%' THEN 1 ELSE 0 END) as verifications")
            ->first();

        $stats = [
            'total' => (int) ($counts->total ?? 0),
            'today' => (int) ($counts->today ?? 0),
            'signings' => (int) ($counts->signings ?? 0),
            'verifications' => (int) ($counts->verifications ?? 0),
        ];

        $availableActions = AuditLog::query()
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action')
            ->values();

        return Inertia::render('Settings/AuditLogs/Index', [
            'logs' => $logs,
            'stats' => $stats,
            'availableActions' => $availableActions,
            'filters' => [
                'search' => $search ?? '',
                'action' => $action ?? 'all',
                'date_from' => $dateFrom ?? '',
                'date_to' => $dateTo ?? '',
            ],
        ]);
    }
}
