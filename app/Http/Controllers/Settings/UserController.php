<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    /**
     * Authorize access for admin / staff only.
     */
    protected function authorizeAdmin(Request $request): void
    {
        if ($request->user()?->isMahasiswa()) {
            abort(403, 'Akses ditolak. Fitur kelola pengguna hanya dapat diakses oleh administrator / pejabat.');
        }
    }

    /**
     * Display a listing of users (Admin, Pejabat, Mahasiswa).
     */
    public function index(Request $request): Response
    {
        $this->authorizeAdmin($request);

        $search = $request->query('search');
        $role = $request->query('role', 'all');
        $studyProgram = $request->query('study_program', 'all');

        $query = User::query()->withCount(['letterRequests', 'documents']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('npm', 'like', "%{$search}%");
            });
        }

        if ($role && $role !== 'all') {
            $query->where('role', $role);
        }

        if ($studyProgram && $studyProgram !== 'all') {
            $query->where('study_program', $studyProgram);
        }

        $users = $query->latest()->paginate(15)->withQueryString();

        $counts = User::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN role = 'mahasiswa' THEN 1 ELSE 0 END) as mahasiswa")
            ->selectRaw("SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as admin")
            ->selectRaw("SUM(CASE WHEN role = 'pejabat' THEN 1 ELSE 0 END) as pejabat")
            ->first();

        $stats = [
            'total' => (int) ($counts->total ?? 0),
            'mahasiswa' => (int) ($counts->mahasiswa ?? 0),
            'admin' => (int) ($counts->admin ?? 0),
            'pejabat' => (int) ($counts->pejabat ?? 0),
        ];

        return Inertia::render('Settings/Users/Index', [
            'users' => $users,
            'stats' => $stats,
            'filters' => [
                'search' => $search ?? '',
                'role' => $role ?? 'all',
                'study_program' => $studyProgram ?? 'all',
            ],
            'studyPrograms' => [
                'Sistem Informasi',
                'Teknik Informatika',
                'Ilmu Komputer',
            ],
        ]);
    }

    /**
     * Store a newly created user account.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'max:100', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(['admin', 'pejabat', 'mahasiswa'])],
            'npm' => ['nullable', 'string', 'max:50'],
            'study_program' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:50'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        User::create([
            'name' => $validated['name'],
            'username' => ($validated['username'] ?? null) ?: null,
            'email' => $validated['email'],
            'role' => $validated['role'],
            'npm' => ($validated['npm'] ?? null) ?: null,
            'study_program' => ($validated['study_program'] ?? null) ?: null,
            'phone' => ($validated['phone'] ?? null) ?: null,
            'password' => Hash::make($validated['password']),
            'email_verified_at' => now(),
        ]);

        return back()->with('success', "Akun pengguna {$validated['name']} berhasil ditambahkan.");
    }

    /**
     * Update an existing user account and role.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'max:100', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(['admin', 'pejabat', 'mahasiswa'])],
            'npm' => ['nullable', 'string', 'max:50'],
            'study_program' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:50'],
        ]);

        if ($user->id === $request->user()->id && $validated['role'] === 'mahasiswa') {
            return back()->with('error', 'Anda tidak dapat menurunkan role akun Anda sendiri menjadi mahasiswa.');
        }

        $user->update([
            'name' => $validated['name'],
            'username' => array_key_exists('username', $validated) ? ($validated['username'] ?: null) : $user->username,
            'email' => $validated['email'],
            'role' => $validated['role'],
            'npm' => array_key_exists('npm', $validated) ? ($validated['npm'] ?: null) : $user->npm,
            'study_program' => array_key_exists('study_program', $validated) ? ($validated['study_program'] ?: null) : $user->study_program,
            'phone' => array_key_exists('phone', $validated) ? ($validated['phone'] ?: null) : $user->phone,
        ]);

        return back()->with('success', "Data pengguna {$user->name} berhasil diperbarui.");
    }

    /**
     * Reset a user's password directly by administrator.
     */
    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('success', "Kata sandi untuk {$user->name} berhasil diatur ulang.");
    }

    /**
     * Remove a user account from storage.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->authorizeAdmin($request);

        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $name = $user->name;
        $user->delete();

        return back()->with('success', "Akun pengguna {$name} berhasil dihapus.");
    }
}
