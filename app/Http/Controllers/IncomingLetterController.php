<?php

namespace App\Http\Controllers;

use App\Models\ArchiveCategory;
use App\Models\IncomingLetter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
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

class IncomingLetterController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        if ($user->isMahasiswa()) {
            abort(403, 'Akses terbatas untuk Administrator dan Tenaga Kependidikan Fakultas.');
        }

        $query = IncomingLetter::query()->with(['creator', 'archive']);

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('subject', 'like', "%{$search}%")
                    ->orWhere('sender', 'like', "%{$search}%")
                    ->orWhere('reference_number', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category') && $request->input('category') !== 'all') {
            $query->where('category', $request->input('category'));
        }

        if ($request->filled('status') && $request->input('status') !== 'all') {
            $query->where('status', $request->input('status'));
        }

        $letters = $query->latest('received_date')->latest('id')->paginate(10)->withQueryString();

        $stats = [
            'total' => IncomingLetter::count(),
            'this_month' => IncomingLetter::whereMonth('received_date', now()->month)
                ->whereYear('received_date', now()->year)
                ->count(),
            'with_file' => IncomingLetter::where(function ($q) {
                $q->whereNotNull('drive_url')->orWhereNotNull('file_path');
            })->count(),
        ];

        $categories = ArchiveCategory::where('is_active', true)
            ->whereIn('letter_direction', ['masuk', 'both'])
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'color']);

        return Inertia::render('IncomingLetters/Index', [
            'letters' => $letters,
            'categories' => $categories,
            'filters' => $request->only(['search', 'category', 'status']),
            'stats' => $stats,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user->isMahasiswa()) {
            abort(403, 'Akses ditolak.');
        }

        $validated = $request->validate([
            'reference_number' => ['nullable', 'string', 'max:150'],
            'sender' => ['required', 'string', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'letter_date' => ['required', 'date'],
            'received_date' => ['required', 'date'],
            'category' => ['required', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'in:received,disposed,archived'],
            'description' => ['nullable', 'string', 'max:2000'],
            'drive_url' => ['nullable', 'url', 'max:1000'],
            'file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'], // Max 10MB
        ]);

        $filePath = null;
        $fileName = null;
        $fileSize = null;

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $fileName = $file->getClientOriginalName();
            $fileSize = $file->getSize();
            $filePath = $file->store('incoming_letters', 'public');
        }

        IncomingLetter::create([
            'reference_number' => $validated['reference_number'] ?? null,
            'sender' => $validated['sender'],
            'subject' => $validated['subject'],
            'letter_date' => $validated['letter_date'],
            'received_date' => $validated['received_date'],
            'category' => $validated['category'],
            'status' => $validated['status'] ?? 'received',
            'description' => $validated['description'] ?? null,
            'drive_url' => $validated['drive_url'] ?? null,
            'file_path' => $filePath,
            'file_name' => $fileName,
            'file_size' => $fileSize,
            'created_by' => $user->id,
        ]);

        return redirect()->route('incoming-letters.index')
            ->with('success', 'Surat masuk berhasil dicatat dan diarsipkan ke dalam sistem.');
    }

    public function update(Request $request, IncomingLetter $incomingLetter): RedirectResponse
    {
        $user = $request->user();
        if ($user->isMahasiswa()) {
            abort(403, 'Akses ditolak.');
        }

        $validated = $request->validate([
            'reference_number' => ['nullable', 'string', 'max:150'],
            'sender' => ['required', 'string', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'letter_date' => ['required', 'date'],
            'received_date' => ['required', 'date'],
            'category' => ['required', 'string', 'max:100'],
            'status' => ['required', 'string', 'in:received,disposed,archived'],
            'description' => ['nullable', 'string', 'max:2000'],
            'drive_url' => ['nullable', 'url', 'max:1000'],
            'file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        if ($request->hasFile('file')) {
            if ($incomingLetter->file_path && Storage::disk('public')->exists($incomingLetter->file_path)) {
                Storage::disk('public')->delete($incomingLetter->file_path);
            }

            $file = $request->file('file');
            $incomingLetter->file_name = $file->getClientOriginalName();
            $incomingLetter->file_size = $file->getSize();
            $incomingLetter->file_path = $file->store('incoming_letters', 'public');
        }

        $incomingLetter->update([
            'reference_number' => $validated['reference_number'] ?? null,
            'sender' => $validated['sender'],
            'subject' => $validated['subject'],
            'letter_date' => $validated['letter_date'],
            'received_date' => $validated['received_date'],
            'category' => $validated['category'],
            'status' => $validated['status'],
            'description' => $validated['description'] ?? null,
            'drive_url' => $validated['drive_url'] ?? null,
        ]);

        return redirect()->route('incoming-letters.index')
            ->with('success', 'Data surat masuk berhasil diperbarui.');
    }

    public function download(IncomingLetter $incomingLetter): BinaryFileResponse
    {
        if (! $incomingLetter->file_path || ! Storage::disk('public')->exists($incomingLetter->file_path)) {
            abort(404, 'Berkas fisik surat masuk tidak ditemukan.');
        }

        $fullPath = Storage::disk('public')->path($incomingLetter->file_path);

        return response()->download($fullPath, $incomingLetter->file_name ?: 'surat-masuk.pdf');
    }

    public function destroy(IncomingLetter $incomingLetter, Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user->isMahasiswa()) {
            abort(403, 'Akses ditolak.');
        }

        if ($incomingLetter->file_path && Storage::disk('public')->exists($incomingLetter->file_path)) {
            Storage::disk('public')->delete($incomingLetter->file_path);
        }

        $subject = $incomingLetter->subject;
        $incomingLetter->delete();

        return redirect()->route('incoming-letters.index')
            ->with('success', "Arsip surat masuk '{$subject}' berhasil dihapus.");
    }

    /**
     * Export Buku Agenda Surat Masuk to Excel (.xlsx).
     */
    public function export(Request $request): StreamedResponse
    {
        if ($request->user()->isMahasiswa()) {
            abort(403, 'Akses ditolak.');
        }

        $query = IncomingLetter::query();

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('subject', 'like', "%{$search}%")
                    ->orWhere('sender', 'like', "%{$search}%")
                    ->orWhere('reference_number', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category') && $request->input('category') !== 'all') {
            $query->where('category', $request->input('category'));
        }

        if ($request->filled('status') && $request->input('status') !== 'all') {
            $query->where('status', $request->input('status'));
        }

        $letters = $query->latest('received_date')->latest('id')->get();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Buku Agenda Surat Masuk');

        $sheet->setCellValue('A1', 'BUKU AGENDA SURAT MASUK - FAKULTAS ILMU KOMPUTER UNIVERSITAS SUBANG');
        $sheet->mergeCells('A1:I1');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 13, 'color' => ['rgb' => '0F766E']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        $sheet->setCellValue('A2', 'Diekspor pada: '.now()->translatedFormat('d F Y H:i').' | Total Data: '.$letters->count().' Surat');
        $sheet->mergeCells('A2:I2');
        $sheet->getStyle('A2')->applyFromArray([
            'font' => ['italic' => true, 'size' => 10, 'color' => ['rgb' => '64748B']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $headers = [
            'A4' => 'NO',
            'B4' => 'NOMOR SURAT',
            'C4' => 'TGL SURAT',
            'D4' => 'TGL DITERIMA',
            'E4' => 'INSTANSI PENGIRIM',
            'F4' => 'PERIHAL',
            'G4' => 'KATEGORI',
            'H4' => 'STATUS',
            'I4' => 'KETERANGAN / LINK DRIVE',
        ];

        foreach ($headers as $cell => $val) {
            $sheet->setCellValue($cell, $val);
        }

        $sheet->getStyle('A4:I4')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F766E']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(24);

        $rowIdx = 5;
        foreach ($letters as $idx => $item) {
            $sheet->setCellValue('A'.$rowIdx, $idx + 1);
            $sheet->setCellValueExplicit('B'.$rowIdx, (string) ($item->reference_number ?? '-'), DataType::TYPE_STRING);
            $sheet->setCellValue('C'.$rowIdx, $item->letter_date?->format('Y-m-d') ?? '-');
            $sheet->setCellValue('D'.$rowIdx, $item->received_date?->format('Y-m-d') ?? '-');
            $sheet->setCellValue('E'.$rowIdx, $item->sender ?? '-');
            $sheet->setCellValue('F'.$rowIdx, $item->subject ?? '-');
            $sheet->setCellValue('G'.$rowIdx, $item->category ?? '-');
            $sheet->setCellValue('H'.$rowIdx, ucfirst((string) ($item->status ?? 'received')));
            $sheet->setCellValue('I'.$rowIdx, trim(($item->description ?? '').($item->drive_url ? ' | '.$item->drive_url : '')) ?: '-');

            $sheet->getStyle("A{$rowIdx}:I{$rowIdx}")->applyFromArray([
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']]],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $rowIdx++;
        }

        foreach (range('A', 'I') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $fileName = 'Buku-Agenda-Surat-Masuk-'.now()->format('Y-m-d').'.xlsx';

        return response()->streamDownload(function () use ($spreadsheet): void {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
