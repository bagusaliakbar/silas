<?php

namespace App\Http\Controllers;

use App\Models\Archive;
use App\Models\IncomingLetter;
use App\Models\Lecturer;
use App\Models\LetterRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GlobalSearchController extends Controller
{
    /**
     * Quick unified search endpoint for the Ctrl+K Command Palette.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        $q = trim((string) $request->query('q', ''));

        if (mb_strlen($q) < 2) {
            return response()->json(['results' => []]);
        }

        $results = [];

        if ($user->isMahasiswa()) {
            $letters = LetterRequest::query()
                ->with('letterType:id,name')
                ->where('user_id', $user->id)
                ->where(function ($query) use ($q) {
                    $query->where('letter_number', 'like', "%{$q}%")
                        ->orWhere('purpose', 'like', "%{$q}%")
                        ->orWhereHas('letterType', fn ($lt) => $lt->where('name', 'like', "%{$q}%"));
                })
                ->latest()
                ->limit(8)
                ->get();

            foreach ($letters as $letter) {
                $results[] = [
                    'group' => 'Riwayat Surat Saya',
                    'title' => $letter->letterType?->name ?? 'Surat Akademik',
                    'subtitle' => ($letter->letter_number ?: 'Menunggu Nomor').' • '.($letter->purpose ?: 'Keperluan Akademik'),
                    'badge' => strtoupper((string) $letter->status),
                    'url' => route('mahasiswa.letters.index', ['search' => $letter->letter_number ?: $q]),
                ];
            }

            return response()->json(['results' => $results]);
        }

        // 1. Surat Keluar
        $letters = LetterRequest::query()
            ->with('letterType:id,name')
            ->where(function ($query) use ($q) {
                $query->where('student_name', 'like', "%{$q}%")
                    ->orWhere('npm', 'like', "%{$q}%")
                    ->orWhere('letter_number', 'like', "%{$q}%")
                    ->orWhere('purpose', 'like', "%{$q}%");
            })
            ->latest()
            ->limit(5)
            ->get();

        foreach ($letters as $letter) {
            $results[] = [
                'group' => 'Surat Keluar',
                'title' => "{$letter->student_name} — ".($letter->letterType?->name ?? 'Surat'),
                'subtitle' => ($letter->letter_number ?: 'Draf / Menunggu No.').($letter->npm ? " • {$letter->npm}" : ''),
                'badge' => $letter->status === 'signed' ? 'TTE SAH' : strtoupper((string) $letter->status),
                'url' => route('letters.show', $letter->uuid),
            ];
        }

        // 2. Surat Masuk
        $incoming = IncomingLetter::query()
            ->where(function ($query) use ($q) {
                $query->where('subject', 'like', "%{$q}%")
                    ->orWhere('sender', 'like', "%{$q}%")
                    ->orWhere('reference_number', 'like', "%{$q}%");
            })
            ->latest('received_date')
            ->limit(4)
            ->get();

        foreach ($incoming as $item) {
            $results[] = [
                'group' => 'Surat Masuk',
                'title' => $item->subject,
                'subtitle' => ($item->reference_number ?: '-')." • {$item->sender}",
                'badge' => 'MASUK',
                'url' => route('incoming-letters.index', ['search' => $item->reference_number ?: $item->subject]),
            ];
        }

        // 3. Pusat Arsip
        $archives = Archive::query()
            ->where(function ($query) use ($q) {
                $query->where('title', 'like', "%{$q}%")
                    ->orWhere('reference_number', 'like', "%{$q}%");
            })
            ->latest('letter_date')
            ->limit(4)
            ->get();

        foreach ($archives as $archive) {
            $results[] = [
                'group' => 'Pusat Arsip',
                'title' => $archive->title,
                'subtitle' => $archive->reference_number ?: 'Dokumen Arsip',
                'badge' => strtoupper((string) $archive->letter_type),
                'url' => route('archives.index', ['search' => $archive->title]),
            ];
        }

        // 4. Data Dosen
        $lecturers = Lecturer::query()
            ->where(function ($query) use ($q) {
                $query->where('name', 'like', "%{$q}%")
                    ->orWhere('nidn', 'like', "%{$q}%")
                    ->orWhere('nip', 'like', "%{$q}%");
            })
            ->orderBy('name')
            ->limit(3)
            ->get();

        foreach ($lecturers as $lecturer) {
            $results[] = [
                'group' => 'Data Dosen',
                'title' => $lecturer->name,
                'subtitle' => ($lecturer->nidn ? "NIDN: {$lecturer->nidn}" : 'Dosen').($lecturer->functional_position ? " • {$lecturer->functional_position}" : ''),
                'badge' => 'DOSEN',
                'url' => route('settings.lecturers.index', ['search' => $lecturer->name]),
            ];
        }

        // 5. Pengguna / Akun
        $users = User::query()
            ->where(function ($query) use ($q) {
                $query->where('name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('npm', 'like', "%{$q}%");
            })
            ->orderBy('name')
            ->limit(3)
            ->get();

        foreach ($users as $u) {
            $results[] = [
                'group' => 'Pengguna & Mahasiswa',
                'title' => $u->name,
                'subtitle' => $u->email.($u->npm ? " • NPM: {$u->npm}" : ''),
                'badge' => strtoupper((string) $u->role),
                'url' => route('settings.users.index', ['search' => $u->email]),
            ];
        }

        return response()->json(['results' => $results]);
    }
}
