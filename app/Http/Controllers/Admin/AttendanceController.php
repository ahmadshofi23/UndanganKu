<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Services\Checkin\AttendanceExport;
use App\Services\Checkin\AttendanceReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Rekap kehadiran hari H (dokumen 16 §4.4).
 *
 * Angkanya disegarkan dengan polling, bukan WebSocket. Satu proses lagi
 * yang harus tetap hidup adalah harga yang tidak sebanding untuk penghitung
 * yang berubah beberapa kali semenit, dan halaman ini dibuka di tengah
 * acara — justru saat paling tidak ada yang sempat memperbaiki proses yang
 * mati.
 */
class AttendanceController extends Controller
{
    public function __construct(
        private readonly AttendanceReport $report,
        private readonly AttendanceExport $export,
    ) {}

    public function index(Request $request, Invitation $invitation): Response
    {
        $this->authorize('manageGuests', $invitation);

        return Inertia::render('Admin/Invitations/Attendance', [
            'invitation' => [
                'slug' => $invitation->slug,
                'title' => $invitation->title,
            ],
            'summary' => $this->report->summary($invitation),
            'categories' => $this->report->byCategory($invitation),
            'recent' => $this->report->recent($invitation),
            'urls' => [
                'data' => route('admin.attendance.data', $invitation),
                'export' => route('admin.attendance.export', $invitation),
                'guests' => route('admin.guests.index', $invitation),
            ],
        ]);
    }

    /** Dipanggil berulang oleh halaman rekap; sengaja ringkas. */
    public function data(Request $request, Invitation $invitation): JsonResponse
    {
        $this->authorize('manageGuests', $invitation);

        return response()->json(['data' => [
            'summary' => $this->report->summary($invitation),
            'categories' => $this->report->byCategory($invitation),
            'recent' => $this->report->recent($invitation),
        ]]);
    }

    public function exportXlsx(Request $request, Invitation $invitation): BinaryFileResponse
    {
        $this->authorize('manageGuests', $invitation);

        /*
         * Ditulis ke berkas sementara lalu dikirim, bukan dialirkan
         * langsung ke keluaran: XLSX adalah arsip ZIP yang butuh menulis
         * mundur ke direktori pusatnya, jadi ia tidak bisa benar-benar
         * dialirkan. deleteFileAfterSend menghapusnya begitu terkirim.
         */
        $path = tempnam(sys_get_temp_dir(), 'hadir_');

        $this->export->write($invitation, $path);

        return response()
            ->download($path, $this->export->filename($invitation), [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend();
    }
}
