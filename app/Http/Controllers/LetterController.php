<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Lecturer;
use App\Models\LetterRequest;
use App\Models\LetterType;
use App\Models\SignatureField;
use App\Notifications\SystemActivityNotification;
use App\Services\AcademicLetterService;
use App\Services\SkService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LetterController extends Controller
{
    public function __construct(
        protected AcademicLetterService $letterService,
        protected SkService $skService
    ) {}

    /**
     * Apply shared filters and role scoping for letter listings and exports.
     *
     * @param  Builder<LetterRequest>  $query
     */
    protected function applyLetterFilters(Builder $query, Request $request): void
    {
        $user = $request->user();

        $isOfficial = $user->isAdmin()
            || str_contains($user->email, 'admin')
            || str_contains($user->email, 'kaprodi')
            || str_contains($user->email, 'dekan')
            || str_contains($user->email, 'wadek')
            || $user->email === 'signer@example.com';

        if (! $isOfficial) {
            $query->where('user_id', $user->id);
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('student_name', 'like', "%{$search}%")
                    ->orWhere('npm', 'like', "%{$search}%")
                    ->orWhere('letter_number', 'like', "%{$search}%")
                    ->orWhere('purpose', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status') && $request->input('status') !== 'all') {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('letter_type_id') && $request->input('letter_type_id') !== 'all') {
            $query->where('letter_type_id', $request->input('letter_type_id'));
        }

        if ($request->filled('study_program') && $request->input('study_program') !== 'all') {
            $query->where('study_program', $request->input('study_program'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->input('date_to'));
        }

        if ($request->boolean('new_student')) {
            $query->where('status', 'submitted')
                ->whereNull('admin_viewed_at')
                ->whereHas('user', fn (Builder $q) => $q->where('role', 'mahasiswa'));
        }

        if ($request->input('pickup_status') === 'pending') {
            $query->where('status', 'signed')
                ->where('can_download_pdf', false)
                ->whereNull('picked_up_at');
        } elseif ($request->input('pickup_status') === 'picked_up') {
            $query->where('status', 'signed')
                ->whereNotNull('picked_up_at');
        }
    }

    /**
     * Display a listing of letters.
     */
    public function index(Request $request): Response
    {
        $query = LetterRequest::with(['letterType', 'document', 'user', 'archive']);
        $this->applyLetterFilters($query, $request);

        $letters = $query->latest()->paginate(10)->withQueryString();

        $statCounts = LetterRequest::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN status = 'submitted' THEN 1 ELSE 0 END) as submitted")
            ->selectRaw("SUM(CASE WHEN status = 'signed' THEN 1 ELSE 0 END) as signed")
            ->selectRaw("SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected")
            ->first();

        $newStudentCount = LetterRequest::query()
            ->where('status', 'submitted')
            ->whereNull('admin_viewed_at')
            ->whereHas('user', fn (Builder $q) => $q->where('role', 'mahasiswa'))
            ->count();

        $pendingPickupCount = LetterRequest::query()
            ->where('status', 'signed')
            ->where('can_download_pdf', false)
            ->whereNull('picked_up_at')
            ->count();

        $stats = [
            'total' => (int) ($statCounts->total ?? 0),
            'submitted' => (int) ($statCounts->submitted ?? 0),
            'signed' => (int) ($statCounts->signed ?? 0),
            'rejected' => (int) ($statCounts->rejected ?? 0),
            'new_student_count' => $newStudentCount,
            'pending_pickup_count' => $pendingPickupCount,
        ];

        $letterTypes = LetterType::query()
            ->orderBy('order')
            ->orderBy('name')
            ->get(['id', 'code', 'name']);

        return Inertia::render('Letters/Index', [
            'letters' => $letters,
            'filters' => $request->only(['search', 'status', 'letter_type_id', 'study_program', 'date_from', 'date_to', 'new_student', 'pickup_status']),
            'stats' => $stats,
            'letterTypes' => $letterTypes,
            'studyPrograms' => [
                'Sistem Informasi',
                'Teknik Informatika',
                'Ilmu Komputer',
            ],
        ]);
    }

    /**
     * Show form to request a new letter.
     */
    public function create(Request $request): Response
    {
        $letterTypes = LetterType::where('is_active', true)
            ->where('code', 'not like', 'sk_%')
            ->where('name', 'not like', 'SK %')
            ->where('name', 'not like', 'Surat Keputusan%')
            ->orderBy('order')
            ->get();
        $signers = AcademicLetterService::getAvailableSigners();
        $lecturers = Lecturer::active()->orderBy('name')->get([
            'id', 'name', 'nidn', 'nip', 'functional_position', 'academic_rank', 'study_program',
        ]);
        $courses = Course::active()->orderBy('name')->get([
            'id', 'code', 'name', 'sks', 'semester', 'study_program',
        ]);

        return Inertia::render('Letters/Create', [
            'letterTypes' => $letterTypes,
            'signers' => $signers,
            'lecturers' => $lecturers,
            'courses' => $courses,
            'user' => $request->user(),
        ]);
    }

    /**
     * Store a newly created letter request and generate draft PDF.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'letter_type_id' => ['required', 'exists:letter_types,id'],
            'student_name' => ['required', 'string', 'max:255'],
            'npm' => ['required', 'string', 'max:50'],
            'study_program' => ['required', 'string', 'max:255'],
            'birth_place' => ['nullable', 'string', 'max:255'],
            'birth_date' => ['nullable', 'date'],
            'address' => ['nullable', 'string'],
            'semester' => ['required', 'integer', 'min:1', 'max:14'],
            'academic_year' => ['required', 'string', 'max:20'],
            'purpose' => ['nullable', 'string'],
            'signer_id' => ['nullable', 'string', 'max:50'],
            'signer_name' => ['nullable', 'string', 'max:255'],
            'signer_title' => ['nullable', 'string', 'max:255'],
            'extra_data' => ['nullable', 'array'],
        ]);

        $signers = collect(AcademicLetterService::getAvailableSigners())->keyBy('id');
        $selectedSigner = $signers->get($validated['signer_id'] ?? 'kaprodi', $signers->get('kaprodi'));

        $letterType = LetterType::find($validated['letter_type_id']);
        if ($letterType && in_array($letterType->code, ['kesanggupan_mengajar', 'pakta_integritas'])) {
            $extra = $validated['extra_data'] ?? [];
            $signerName = ! empty($extra['lecturer_name']) ? $extra['lecturer_name'] : $validated['student_name'];
            $signerTitle = 'Dosen Pengampu';
        } else {
            $signerName = ! empty($validated['signer_name']) ? $validated['signer_name'] : ($selectedSigner['name'] ?? 'BAGUS ALI AKBAR, S.Si., M.Kom');
            $signerTitle = ! empty($validated['signer_title']) ? $validated['signer_title'] : ($selectedSigner['signature_title'] ?? 'Ka. Program Studi');
        }

        $letter = LetterRequest::create([
            'user_id' => $request->user()->id,
            'letter_type_id' => $validated['letter_type_id'],
            'student_name' => $validated['student_name'],
            'npm' => $validated['npm'],
            'study_program' => $validated['study_program'] ?? 'Sistem Informasi',
            'birth_place' => $validated['birth_place'] ?? null,
            'birth_date' => $validated['birth_date'] ?? null,
            'address' => $validated['address'] ?? null,
            'semester' => $validated['semester'],
            'academic_year' => $validated['academic_year'],
            'purpose' => $validated['purpose'] ?? null,
            'extra_data' => $validated['extra_data'] ?? [],
            'status' => 'submitted',
            'signer_name' => $signerName,
            'signer_title' => $signerTitle,
        ]);

        // Automatically generate standard PDF document
        $this->letterService->generatePdf($letter);

        $letter->load('letterType');
        $letterTypeName = $letter->letterType?->name ?? 'Surat Akademik';

        $request->user()->notify(new SystemActivityNotification(
            title: 'Pengajuan Surat Diterbitkan',
            message: "Permohonan {$letterTypeName} untuk {$letter->student_name} telah dibuat.",
            url: route('letters.show', $letter->uuid),
            category: 'letter_submitted',
            icon: 'document'
        ));

        return redirect()->route('letters.show', $letter->uuid)
            ->with('success', 'Permohonan surat berhasil diajukan dan draf dokumen telah diterbitkan.');
    }

    /**
     * Display letter detail.
     */
    public function show(LetterRequest $letter, Request $request): Response
    {
        if ($request->user() && ! $request->user()->isMahasiswa() && $letter->admin_viewed_at === null) {
            $viewedAt = now();
            LetterRequest::whereKey($letter->id)->update(['admin_viewed_at' => $viewedAt]);
            $letter->admin_viewed_at = $viewedAt;
        }

        $letter->load(['letterType', 'document.signatureFields', 'user']);

        $pdfBase64 = null;
        if ($letter->document) {
            $targetPath = ($letter->document->isSigned() && $letter->document->signed_file_path)
                ? $letter->document->signed_file_path
                : $letter->document->file_path;

            $fullPath = Storage::disk('local')->path($targetPath);
            if (file_exists($fullPath)) {
                $pdfBase64 = base64_encode(file_get_contents($fullPath));
            }
        }

        $signers = AcademicLetterService::getAvailableSigners();

        return Inertia::render('Letters/Show', [
            'letter' => $letter,
            'pdfBase64' => $pdfBase64,
            'signers' => $signers,
            'verificationUrl' => $letter->document ? route('documents.verify', $letter->document->verification_token) : null,
        ]);
    }

    /**
     * Update the designated signer for this letter request and refresh draft PDF.
     */
    public function updateSigner(LetterRequest $letter, Request $request): RedirectResponse
    {
        if ($request->user()->isMahasiswa()) {
            abort(403, 'Akses ditolak.');
        }

        if ($letter->isSigned()) {
            return back()->with('error', 'Surat yang sudah ditandatangani tidak dapat diubah penandatangannya.');
        }

        $validated = $request->validate([
            'signer_id' => ['required', 'string', 'max:50'],
        ]);

        $signers = collect(AcademicLetterService::getAvailableSigners(false))->keyBy('id');
        $selectedSigner = $signers->get($validated['signer_id']);

        if (! $selectedSigner) {
            return back()->with('error', 'Pejabat penandatangan tidak valid.');
        }

        $letter->update([
            'signer_name' => $selectedSigner['name'],
            'signer_title' => $selectedSigner['signature_title'],
        ]);

        // Check if letter is SK (Surat Keputusan)
        $isSk = str_starts_with($letter->letterType?->code ?? '', 'sk_');

        if ($isSk) {
            // Re-render SK PDF
            $pdfContent = $this->skService->renderSkPdf($letter, false);
            if ($letter->document && $letter->document->file_path) {
                Storage::disk('local')->put($letter->document->file_path, $pdfContent);
                $fullPath = Storage::disk('local')->path($letter->document->file_path);
                $sha256 = hash('sha256', $pdfContent);

                $letter->document->update([
                    'file_size' => strlen($pdfContent),
                    'sha256_original' => $sha256,
                    'metadata' => array_merge($letter->document->metadata ?? [], [
                        'signer_name' => $selectedSigner['name'],
                        'signer_title' => $selectedSigner['signature_title'],
                    ]),
                ]);

                // Update signature field position & signer info
                $sigField = SignatureField::where('document_id', $letter->document->id)->first();
                if ($sigField) {
                    $sigPage = (int) $this->skService->skSignaturePage;
                    $sigY = $this->skService->skSignatureY;
                    $posYPercent = round((($sigY + 12) / 297) * 100, 1);
                    $signerEmail = $selectedSigner['email'] ?? 'tepipeirisal@unsub.ac.id';

                    $sigField->update([
                        'signer_name' => $selectedSigner['name'],
                        'signer_email' => $signerEmail,
                        'page_number' => $sigPage,
                        'pos_y' => $posYPercent,
                    ]);
                }
            }
        } else {
            // Re-generate draft PDF with updated opening & signature block
            $this->letterService->generatePdf($letter);
        }

        return back()->with('success', 'Pejabat penandatangan berhasil diubah menjadi: '.$selectedSigner['display_name'].' ('.$selectedSigner['signature_title'].'). Draf PDF telah diperbarui.');
    }

    /**
     * Toggle download permission for students.
     */
    public function toggleDownload(LetterRequest $letter, Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user->isMahasiswa()) {
            abort(403, 'Akses ditolak.');
        }

        $validated = $request->validate([
            'can_download_pdf' => ['required', 'boolean'],
            'pickup_note' => ['nullable', 'string', 'max:255'],
        ]);

        $letter->update([
            'can_download_pdf' => $validated['can_download_pdf'],
            'pickup_note' => $validated['pickup_note'] ?? null,
        ]);

        $statusMsg = $letter->can_download_pdf
            ? 'Unduhan PDF mandiri oleh mahasiswa telah diaktifkan.'
            : 'Unduhan PDF dinonaktifkan. Mahasiswa diarahkan untuk mengambil surat cetak fisik di Fakultas.';

        return back()->with('success', $statusMsg);
    }

    /**
     * Upload scanned PDF/image or Google Drive link of physical/manual signed letter and finalize letter.
     */
    public function uploadManualSigned(LetterRequest $letter, Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user->isMahasiswa()) {
            abort(403, 'Akses ditolak.');
        }

        $validated = $request->validate([
            'signed_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'], // max 10MB
            'drive_link' => ['nullable', 'url', 'max:1000'],
        ]);

        if (! $request->hasFile('signed_file') && empty($validated['drive_link'])) {
            return back()->withErrors([
                'signed_file' => 'Silakan pilih berkas scan untuk diunggah atau masukkan link Google Drive dokumen.',
            ]);
        }

        $storedPath = $letter->manual_signed_file_path;
        $driveLink = $validated['drive_link'] ?? null;

        if ($request->hasFile('signed_file')) {
            $file = $request->file('signed_file');
            $extension = $file->getClientOriginalExtension();
            $filename = 'manual-signed-'.$letter->uuid.'-'.time().'.'.$extension;
            $storedPath = $file->storeAs('letters/manual_signed', $filename, 'local');
            // Jika admin mengunggah file langsung, reset drive link agar mode file yang aktif
            $driveLink = null;
        } elseif (! empty($driveLink)) {
            // Jika admin memasukkan link Google Drive, reset path file manual agar mode drive yang aktif
            $storedPath = null;
        }

        // Update Document if exists
        if ($letter->document) {
            $effectiveSignedPath = $storedPath ?: ($driveLink ? null : $letter->document->signed_file_path);
            $sha256Signed = $letter->document->sha256_signed;

            if ($effectiveSignedPath && Storage::disk('local')->exists($effectiveSignedPath)) {
                $sha256Signed = hash_file('sha256', Storage::disk('local')->path($effectiveSignedPath));
            } elseif (! $effectiveSignedPath) {
                $sha256Signed = null;
            }

            $letter->document->update([
                'signed_file_path' => $effectiveSignedPath,
                'sha256_signed' => $sha256Signed,
                'status' => 'signed',
                'signed_at' => now(),
                'signing_method' => 'manual_stamp',
            ]);
        }

        $letter->update([
            'status' => 'signed',
            'signing_mode' => 'manual',
            'manual_signed_file_path' => $storedPath,
            'manual_drive_link' => $driveLink,
            'signed_at' => now(),
        ]);

        $letter->refresh();
        $letter->load(['user', 'letterType', 'document']);
        $letterTypeName = $letter->letterType?->name ?? 'Surat Akademik';
        $letterNumber = $letter->letter_number ?? 'Resmi';

        $attachmentPath = null;
        $attachmentName = null;
        if ($letter->manual_signed_file_path) {
            $fullPath = Storage::disk('local')->path($letter->manual_signed_file_path);
            if (file_exists($fullPath)) {
                $attachmentPath = $fullPath;
                $attachmentName = Str::slug($letterTypeName).'-'.($letter->npm ?? 'dokumen').'.pdf';
            }
        }

        // Notify student
        if ($letter->user) {
            $letter->user->notify(new SystemActivityNotification(
                title: 'Surat Selesai Ditandatangani & Dicap Basah',
                message: "Surat {$letterTypeName} ({$letterNumber}) telah selesai ditandatangani manual dan disahkan oleh Fakultas.",
                url: $letter->user->isMahasiswa() ? route('mahasiswa.letters.index') : route('letters.show', $letter->uuid),
                category: 'letter_signed',
                icon: 'check-circle',
                attachmentPath: $attachmentPath,
                attachmentName: $attachmentName,
                letter: $letter
            ));
        }

        return back()->with('success', 'Hasil tanda tangan & cap manual berhasil disimpan. Surat kini berstatus Sah/Selesai.');
    }

    /**
     * Kaprodi one-click approval & TTE digital seal with QR Code.
     */
    public function sign(LetterRequest $letter, Request $request): RedirectResponse
    {
        if ($request->user()->isMahasiswa()) {
            abort(403, 'Akses ditolak.');
        }

        if ($letter->isSigned()) {
            return back()->with('error', 'Surat ini telah ditandatangani.');
        }

        $this->letterService->approveAndSeal($letter);
        $letter->refresh();
        $letter->load(['user', 'letterType', 'document']);

        $letterTypeName = $letter->letterType?->name ?? 'Surat Akademik';
        $letterNumber = $letter->letter_number ?? 'Resmi';

        $attachmentPath = null;
        $attachmentName = null;
        if ($letter->document && $letter->document->signed_file_path) {
            $fullPath = Storage::disk('local')->path($letter->document->signed_file_path);
            if (file_exists($fullPath)) {
                $attachmentPath = $fullPath;
                $attachmentName = Str::slug($letterTypeName).'-'.($letter->npm ?? 'dokumen').'.pdf';
            }
        }

        // Notify the student / applicant
        if ($letter->user) {
            $letter->user->notify(new SystemActivityNotification(
                title: 'Surat Selesai Ditandatangani (TTE)',
                message: "Surat {$letterTypeName} ({$letterNumber}) telah ditandatangani secara elektronik (TTE) dan siap diunduh.",
                url: $letter->user->isMahasiswa() ? route('mahasiswa.letters.index') : route('letters.show', $letter->uuid),
                category: 'letter_signed',
                icon: 'check-circle',
                attachmentPath: $attachmentPath,
                attachmentName: $attachmentName,
                letter: $letter
            ));
        }

        // Notify the signer
        $request->user()->notify(new SystemActivityNotification(
            title: 'Surat Berhasil Ditandatangani',
            message: "Anda telah membubuhkan TTE pada {$letterTypeName} ({$letterNumber}) untuk {$letter->student_name}.",
            url: route('letters.show', $letter->uuid),
            category: 'letter_signed',
            icon: 'check-circle',
            letter: $letter
        ));

        return back()->with('success', 'Surat berhasil disetujui dan ditandatangani secara elektronik (TTE) berlogo Universitas Subang.');
    }

    /**
     * Reject letter request.
     */
    public function reject(LetterRequest $letter, Request $request): RedirectResponse
    {
        if ($request->user()->isMahasiswa()) {
            abort(403, 'Akses ditolak.');
        }

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ]);

        $letter->update([
            'status' => 'rejected',
            'rejection_reason' => $validated['rejection_reason'],
        ]);

        $letter->load(['user', 'letterType']);
        $letterTypeName = $letter->letterType?->name ?? 'Surat Akademik';

        // Notify student of rejection
        if ($letter->user) {
            $letter->user->notify(new SystemActivityNotification(
                title: 'Permohonan Surat Ditolak',
                message: "Permohonan {$letterTypeName} Anda ditolak. Alasan: {$validated['rejection_reason']}",
                url: $letter->user->isMahasiswa() ? route('mahasiswa.letters.index') : route('letters.show', $letter->uuid),
                category: 'letter_rejected',
                icon: 'x-circle',
                letter: $letter,
                details: [
                    'Alasan Penolakan' => $validated['rejection_reason'],
                ]
            ));
        }

        $request->user()->notify(new SystemActivityNotification(
            title: 'Permohonan Surat Ditolak',
            message: "Anda telah menolak permohonan {$letterTypeName} untuk {$letter->student_name}.",
            url: route('letters.show', $letter->uuid),
            category: 'letter_rejected',
            icon: 'x-circle',
            letter: $letter
        ));

        return back()->with('success', 'Permohonan surat ditolak.');
    }

    /**
     * Record or undo physical document pickup at Tata Usaha Fakultas.
     */
    public function markPickedUp(LetterRequest $letter, Request $request): RedirectResponse
    {
        if ($request->user()->isMahasiswa()) {
            abort(403, 'Akses ditolak.');
        }

        if ($letter->status !== 'signed') {
            return back()->with('error', 'Hanya surat yang sudah disahkan yang dapat dicatat pengambilannya.');
        }

        if ($request->boolean('undo')) {
            $letter->update([
                'picked_up_at' => null,
                'picked_up_by_name' => null,
                'picked_up_officer_id' => null,
                'picked_up_officer_name' => null,
            ]);

            return back()->with('success', 'Status pengambilan berkas fisik berhasil dibatalkan.');
        }

        $validated = $request->validate([
            'picked_up_by_name' => ['required', 'string', 'max:255'],
            'pickup_note' => ['nullable', 'string', 'max:500'],
        ]);

        $payload = [
            'picked_up_at' => now(),
            'picked_up_by_name' => trim($validated['picked_up_by_name']),
            'picked_up_officer_id' => $request->user()->id,
            'picked_up_officer_name' => $request->user()->name,
        ];

        if ($request->filled('pickup_note')) {
            $payload['pickup_note'] = trim($validated['pickup_note']);
        }

        $letter->update($payload);
        $letter->load(['user', 'letterType']);

        if ($letter->user && $letter->user->id !== $request->user()->id) {
            $letterTypeName = $letter->letterType?->name ?? 'Surat Akademik';
            $letterNumber = $letter->letter_number ?? '-';

            $letter->user->notify(new SystemActivityNotification(
                title: 'Berkas Surat Telah Diambil',
                message: "Berkas fisik {$letterTypeName} ({$letterNumber}) telah diambil oleh {$payload['picked_up_by_name']} (Petugas TU: {$payload['picked_up_officer_name']}).",
                url: $letter->user->isMahasiswa() ? route('mahasiswa.letters.index') : route('letters.show', $letter->uuid),
                category: 'letter_picked_up',
                icon: 'check-circle',
                letter: $letter
            ));
        }

        return back()->with('success', 'Serah terima berkas fisik berhasil dicatat.');
    }

    /**
     * Delete letter request and its associated files.
     */
    public function destroy(LetterRequest $letter, Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user->isMahasiswa() && $letter->user_id !== $user->id) {
            abort(403, 'Akses ditolak.');
        }

        $letterTypeName = $letter->letterType?->name ?? 'Surat';
        $letterNumber = $letter->letter_number ?? '';

        // Delete associated Document and files if exists
        if ($letter->document) {
            if ($letter->document->file_path && Storage::disk('local')->exists($letter->document->file_path)) {
                Storage::disk('local')->delete($letter->document->file_path);
            }
            if ($letter->document->signed_file_path && Storage::disk('local')->exists($letter->document->signed_file_path)) {
                Storage::disk('local')->delete($letter->document->signed_file_path);
            }
            $letter->document->delete();
        }

        // Delete associated manual uploaded signed file if exists
        if ($letter->manual_signed_file_path && Storage::disk('local')->exists($letter->manual_signed_file_path)) {
            Storage::disk('local')->delete($letter->manual_signed_file_path);
        }

        // Delete associated archive if any
        if ($letter->archive) {
            $letter->archive->delete();
        }

        $letter->delete();

        return redirect()->route('letters.index')
            ->with('success', "{$letterTypeName} ".($letterNumber ? "({$letterNumber}) " : '').'berhasil dihapus.');
    }

    /**
     * Download the official letter PDF.
     */
    public function download(LetterRequest $letter, Request $request): BinaryFileResponse
    {
        if (! $letter->document) {
            abort(404, 'Dokumen surat belum diterbitkan.');
        }

        $targetPath = ($letter->document->isSigned() && $letter->document->signed_file_path)
            ? $letter->document->signed_file_path
            : $letter->document->file_path;

        $path = Storage::disk('local')->path($targetPath);

        if (! file_exists($path)) {
            abort(404, 'File PDF tidak ditemukan.');
        }

        $filename = 'SURAT_'.Str::slug($letter->letterType->code).'_'.$letter->npm.'.pdf';

        return response()->download($path, $filename);
    }

    /**
     * Bulk approve & digitally seal (TTE) multiple pending letter requests at once.
     */
    public function bulkSign(Request $request): RedirectResponse
    {
        if ($request->user()->isMahasiswa()) {
            abort(403, 'Akses ditolak.');
        }

        $validated = $request->validate([
            'uuids' => ['required', 'array', 'min:1', 'max:50'],
            'uuids.*' => ['required', 'string'],
        ]);

        $letters = LetterRequest::query()
            ->whereIn('uuid', $validated['uuids'])
            ->where('status', '!=', 'signed')
            ->with(['user', 'letterType', 'document'])
            ->get();

        if ($letters->isEmpty()) {
            return back()->with('error', 'Tidak ada permohonan surat berstatus menunggu TTE yang dipilih.');
        }

        $signedCount = 0;

        foreach ($letters as $letter) {
            if ($letter->isSigned()) {
                continue;
            }

            $this->letterService->approveAndSeal($letter);
            $letter->refresh();
            $letter->load(['user', 'letterType', 'document']);

            $letterTypeName = $letter->letterType?->name ?? 'Surat Akademik';
            $letterNumber = $letter->letter_number ?? 'Resmi';

            $attachmentPath = null;
            $attachmentName = null;
            if ($letter->document && $letter->document->signed_file_path) {
                $fullPath = Storage::disk('local')->path($letter->document->signed_file_path);
                if (file_exists($fullPath)) {
                    $attachmentPath = $fullPath;
                    $attachmentName = Str::slug($letterTypeName).'-'.($letter->npm ?? 'dokumen').'.pdf';
                }
            }

            if ($letter->user) {
                $letter->user->notify(new SystemActivityNotification(
                    title: 'Surat Selesai Ditandatangani (TTE)',
                    message: "Surat {$letterTypeName} ({$letterNumber}) telah ditandatangani secara elektronik (TTE) dan siap diunduh.",
                    url: $letter->user->isMahasiswa() ? route('mahasiswa.letters.index') : route('letters.show', $letter->uuid),
                    category: 'letter_signed',
                    icon: 'check-circle',
                    attachmentPath: $attachmentPath,
                    attachmentName: $attachmentName,
                    letter: $letter
                ));
            }

            $signedCount++;
        }

        $request->user()->notify(new SystemActivityNotification(
            title: 'TTE Massal Berhasil Diproses',
            message: "Anda berhasil menandatangani {$signedCount} surat secara elektronik (TTE) sekaligus.",
            url: route('letters.index', ['status' => 'signed']),
            category: 'info',
            icon: 'check-circle'
        ));

        return back()->with('success', "{$signedCount} surat berhasil disetujui dan ditandatangani secara elektronik (TTE) sekaligus.");
    }

    /**
     * Bulk toggle student PDF download permission.
     */
    public function bulkToggleDownload(Request $request): RedirectResponse
    {
        if ($request->user()->isMahasiswa()) {
            abort(403, 'Akses ditolak.');
        }

        $validated = $request->validate([
            'uuids' => ['required', 'array', 'min:1', 'max:100'],
            'uuids.*' => ['required', 'string'],
            'can_download_pdf' => ['required', 'boolean'],
        ]);

        $updated = LetterRequest::query()
            ->whereIn('uuid', $validated['uuids'])
            ->update(['can_download_pdf' => $validated['can_download_pdf']]);

        $statusLabel = $validated['can_download_pdf'] ? 'diizinkan' : 'dinonaktifkan';

        return back()->with('success', "Izin unduh PDF mandiri untuk {$updated} surat berhasil {$statusLabel}.");
    }

    /**
     * Export Buku Agenda Surat Keluar to Excel (.xlsx) respecting active filters.
     */
    public function export(Request $request): StreamedResponse
    {
        if ($request->user()->isMahasiswa()) {
            abort(403, 'Akses ditolak.');
        }

        $query = LetterRequest::query()->with(['letterType', 'user']);
        $this->applyLetterFilters($query, $request);
        $letters = $query->latest()->get();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Buku Agenda Surat Keluar');

        $sheet->setCellValue('A1', 'BUKU AGENDA SURAT KELUAR - FAKULTAS ILMU KOMPUTER UNIVERSITAS SUBANG');
        $sheet->mergeCells('A1:J1');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 13, 'color' => ['rgb' => '1E3A8A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        $sheet->setCellValue('A2', 'Diekspor pada: '.now()->translatedFormat('d F Y H:i').' | Total Data: '.$letters->count().' Surat');
        $sheet->mergeCells('A2:J2');
        $sheet->getStyle('A2')->applyFromArray([
            'font' => ['italic' => true, 'size' => 10, 'color' => ['rgb' => '64748B']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $headers = [
            'A4' => 'NO',
            'B4' => 'NOMOR SURAT',
            'C4' => 'TANGGAL PENGAJUAN',
            'D4' => 'JENIS SURAT',
            'E4' => 'NAMA SUBJEK / MAHASISWA',
            'F4' => 'NPM / NIDN',
            'G4' => 'PROGRAM STUDI',
            'H4' => 'KEPERLUAN / PERIHAL',
            'I4' => 'PENANDATANGAN',
            'J4' => 'STATUS',
        ];

        foreach ($headers as $cell => $val) {
            $sheet->setCellValue($cell, $val);
        }

        $sheet->getStyle('A4:J4')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E3A8A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(24);

        $rowIdx = 5;
        foreach ($letters as $idx => $letter) {
            $statusMap = [
                'signed' => 'Selesai (TTE Sah)',
                'submitted' => 'Diproses / Menunggu TTE',
                'rejected' => 'Ditolak',
                'draft' => 'Draf',
            ];

            $sheet->setCellValue('A'.$rowIdx, $idx + 1);
            $sheet->setCellValueExplicit('B'.$rowIdx, $letter->letter_number ?? '-', DataType::TYPE_STRING);
            $sheet->setCellValue('C'.$rowIdx, $letter->created_at?->format('Y-m-d H:i') ?? '-');
            $sheet->setCellValue('D'.$rowIdx, $letter->letterType?->name ?? 'Surat Akademik');
            $sheet->setCellValue('E'.$rowIdx, $letter->student_name ?? '-');
            $sheet->setCellValueExplicit('F'.$rowIdx, (string) ($letter->npm ?? '-'), DataType::TYPE_STRING);
            $sheet->setCellValue('G'.$rowIdx, $letter->study_program ?? '-');
            $sheet->setCellValue('H'.$rowIdx, $letter->purpose ?? '-');
            $sheet->setCellValue('I'.$rowIdx, trim(($letter->signer_name ?? '').($letter->signer_title ? " ({$letter->signer_title})" : '')) ?: '-');
            $sheet->setCellValue('J'.$rowIdx, $statusMap[$letter->status] ?? ucfirst((string) $letter->status));

            $sheet->getStyle("A{$rowIdx}:J{$rowIdx}")->applyFromArray([
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']]],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $rowIdx++;
        }

        foreach (range('A', 'J') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $fileName = 'Buku-Agenda-Surat-Keluar-'.now()->format('Y-m-d').'.xlsx';

        return response()->streamDownload(function () use ($spreadsheet): void {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
