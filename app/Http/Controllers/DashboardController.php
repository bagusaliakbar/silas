<?php

namespace App\Http\Controllers;

use App\Models\DigitalCertificate;
use App\Models\Document;
use App\Models\IncomingLetter;
use App\Models\LetterRequest;
use App\Models\SigningOfficial;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Display the admin/pejabat executive dashboard.
     */
    public function index(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        if ($user->isMahasiswa()) {
            return redirect()->route('mahasiswa.dashboard');
        }

        // 1. Consolidated Letter Stats (single query)
        $letterCounts = LetterRequest::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN status = 'submitted' THEN 1 ELSE 0 END) as pending")
            ->selectRaw("SUM(CASE WHEN status = 'signed' THEN 1 ELSE 0 END) as signed")
            ->selectRaw("SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected")
            ->selectRaw("SUM(CASE WHEN status = 'submitted' AND admin_viewed_at IS NULL AND EXISTS (SELECT 1 FROM users WHERE users.id = letter_requests.user_id AND users.role = 'mahasiswa') THEN 1 ELSE 0 END) as new_student_count")
            ->first();

        $letterStats = [
            'total' => (int) ($letterCounts->total ?? 0),
            'pending' => (int) ($letterCounts->pending ?? 0),
            'signed' => (int) ($letterCounts->signed ?? 0),
            'rejected' => (int) ($letterCounts->rejected ?? 0),
            'new_student_count' => (int) ($letterCounts->new_student_count ?? 0),
        ];

        // 2. Consolidated Document Stats (single query)
        $docCounts = Document::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as draft")
            ->selectRaw("SUM(CASE WHEN status = 'signed' THEN 1 ELSE 0 END) as signed")
            ->first();

        $documentStats = [
            'total' => (int) ($docCounts->total ?? 0),
            'draft' => (int) ($docCounts->draft ?? 0),
            'pending' => (int) ($docCounts->draft ?? 0),
            'signed' => (int) ($docCounts->signed ?? 0),
            'completed' => (int) ($docCounts->signed ?? 0),
        ];

        // 3. Certificate Stats (2 queries total instead of 4)
        $fallbackCert = DigitalCertificate::query()
            ->orderByRaw('CASE WHEN user_id = ? AND is_default = 1 THEN 0 WHEN is_default = 1 THEN 1 ELSE 2 END', [$user->id])
            ->first();

        $certCounts = DigitalCertificate::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as faculty_active')
            ->selectRaw('SUM(CASE WHEN is_active = 1 AND user_id = ? THEN 1 ELSE 0 END) as user_active', [$user->id])
            ->first();

        $userActiveCerts = (int) ($certCounts->user_active ?? 0);
        $totalActiveCerts = (int) ($certCounts->faculty_active ?? 0);

        $certificateStats = [
            'total' => (int) ($certCounts->total ?? 0),
            'active' => $userActiveCerts ?: $totalActiveCerts,
            'user_active' => $userActiveCerts,
            'faculty_active' => $totalActiveCerts,
            'default' => $fallbackCert,
        ];

        // 4. Queues & Activity Feeds
        $newStudentLetters = $letterStats['new_student_count'] > 0
            ? LetterRequest::with(['letterType'])
                ->where('status', 'submitted')
                ->whereNull('admin_viewed_at')
                ->whereHas('user', fn ($q) => $q->where('role', 'mahasiswa'))
                ->latest()
                ->take(5)
                ->get()
            : collect();

        $pendingLetters = LetterRequest::with(['letterType', 'document'])
            ->select('letter_requests.*')
            ->addSelect([
                'user_role' => User::select('role')
                    ->whereColumn('users.id', 'letter_requests.user_id')
                    ->limit(1),
            ])
            ->where('status', 'submitted')
            ->latest()
            ->take(6)
            ->get();

        $recentLetters = LetterRequest::with(['letterType', 'document'])
            ->latest()
            ->take(6)
            ->get();

        $recentDocuments = Document::with('user')
            ->latest()
            ->take(5)
            ->get();

        $activeSigners = SigningOfficial::where('is_active', true)
            ->orderBy('order')
            ->get();

        // 5. Analytics: 6-Month Volume Trend (DB-agnostic for MySQL & SQLite) + SLA
        $windowStart = now()->subMonths(5)->startOfMonth();
        $outgoingRecords = LetterRequest::query()
            ->where('created_at', '>=', $windowStart)
            ->get(['created_at', 'signed_at', 'status']);

        $incomingRecords = IncomingLetter::query()
            ->where('received_date', '>=', $windowStart->toDateString())
            ->get(['received_date']);

        $monthlyTrend = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = now()->subMonths($i);
            $ym = $month->format('Y-m');
            $monthlyTrend[$ym] = [
                'key' => $ym,
                'label' => $month->translatedFormat('M Y'),
                'short' => $month->translatedFormat('M'),
                'outgoing' => 0,
                'incoming' => 0,
            ];
        }

        $totalMinutes = 0;
        $slaSampleCount = 0;
        $under24hCount = 0;

        foreach ($outgoingRecords as $rec) {
            $ym = Carbon::parse($rec->created_at)->format('Y-m');
            if (isset($monthlyTrend[$ym])) {
                $monthlyTrend[$ym]['outgoing']++;
            }

            if ($rec->status === 'signed' && $rec->signed_at && $rec->created_at) {
                $mins = max(1, (int) Carbon::parse($rec->created_at)->diffInMinutes(Carbon::parse($rec->signed_at)));
                $totalMinutes += $mins;
                $slaSampleCount++;
                if ($mins <= 1440) {
                    $under24hCount++;
                }
            }
        }

        foreach ($incomingRecords as $inc) {
            if (! $inc->received_date) {
                continue;
            }
            $ym = Carbon::parse($inc->received_date)->format('Y-m');
            if (isset($monthlyTrend[$ym])) {
                $monthlyTrend[$ym]['incoming']++;
            }
        }

        $avgMinutes = $slaSampleCount > 0 ? (int) round($totalMinutes / $slaSampleCount) : 0;
        $slaStats = [
            'sample_count' => $slaSampleCount,
            'avg_minutes' => $avgMinutes,
            'avg_label' => $avgMinutes === 0
                ? '-'
                : ($avgMinutes < 60
                    ? "{$avgMinutes} mnt"
                    : round($avgMinutes / 60, 1).' jam'),
            'under_24h_percent' => $slaSampleCount > 0 ? (int) round(($under24hCount / $slaSampleCount) * 100) : 100,
        ];

        // 6. Top 5 Most Requested Letter Types (single join query)
        $topLetterTypes = LetterRequest::query()
            ->join('letter_types', 'letter_types.id', '=', 'letter_requests.letter_type_id')
            ->selectRaw('letter_requests.letter_type_id as id, letter_types.name as name, COUNT(*) as total')
            ->groupBy('letter_requests.letter_type_id', 'letter_types.name')
            ->orderByDesc('total')
            ->limit(5)
            ->get()
            ->map(fn ($row) => [
                'id' => (int) $row->id,
                'name' => $row->name ?? 'Surat Lainnya',
                'total' => (int) $row->total,
            ])
            ->values();

        return Inertia::render('Dashboard', [
            'user' => $user,
            'letterStats' => $letterStats,
            'documentStats' => $documentStats,
            'certificateStats' => $certificateStats,
            'newStudentLetters' => $newStudentLetters,
            'pendingLetters' => $pendingLetters,
            'recentLetters' => $recentLetters,
            'recentDocuments' => $recentDocuments,
            'activeSigners' => $activeSigners,
            'analytics' => [
                'monthlyTrend' => array_values($monthlyTrend),
                'topLetterTypes' => $topLetterTypes,
                'sla' => $slaStats,
            ],
        ]);
    }
}
