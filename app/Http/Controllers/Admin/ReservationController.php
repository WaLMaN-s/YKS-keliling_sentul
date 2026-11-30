<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class ReservationController extends Controller
{
    /**
     * Administrasi / Data Reservasi (Figma 2-Column Table + Side Detail).
     */
    public function index(Request $request)
    {
        $status = $request->query('status');
        $rescheduleFilter = $request->query('reschedule');
        $search = $request->query('q');
        $selectedCode = $request->query('select');

        $hasRescheduleCol = Schema::hasColumn('yks_bookings', 'reschedule_status');

        // Hitung jumlah per status untuk badge tab
        $counts = [
            'all' => DB::table('yks_bookings')->count(),
            'lunas' => DB::table('yks_bookings')->where('payment_status', 'Lunas')->count(),
            'verifikasi' => DB::table('yks_bookings')->where('payment_status', 'Menunggu Verifikasi')->count(),
            'belum_bayar' => DB::table('yks_bookings')->where('payment_status', 'Menunggu Pembayaran')->count(),
            'dibatalkan' => DB::table('yks_bookings')->where('payment_status', 'Dibatalkan')->count(),
            'reschedule_pending' => $hasRescheduleCol
                ? DB::table('yks_bookings')->where('reschedule_status', 'pending')->count()
                : 0,
        ];

        $selectCols = [
            'yks_bookings.*',
            'yks_packages.name as package_name',
            'yks_packages.slug as package_slug',
            'yks_packages.price as package_price',
            'yks_packages.duration as package_duration',
            'yks_packages.meeting_point as meeting_point',
        ];
        if (Schema::hasColumn('yks_packages', 'satuan_harga')) {
            $selectCols[] = 'yks_packages.satuan_harga as package_satuan_harga';
            $selectCols[] = 'yks_packages.kapasitas_peserta as package_kapasitas_peserta';
        }

        $query = DB::table('yks_bookings')
            ->join('yks_packages', 'yks_bookings.package_id', '=', 'yks_packages.id')
            ->select($selectCols);

        if ($status) {
            $query->where('yks_bookings.payment_status', $status);
        }

        if ($rescheduleFilter === 'pending' && $hasRescheduleCol) {
            $query->where('yks_bookings.reschedule_status', 'pending');
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('yks_bookings.booking_code', 'like', "%{$search}%")
                  ->orWhere('yks_bookings.customer_name', 'like', "%{$search}%")
                  ->orWhere('yks_bookings.customer_phone', 'like', "%{$search}%")
                  ->orWhere('yks_packages.name', 'like', "%{$search}%");
            });
        }

        if ($rescheduleFilter === 'pending' && $hasRescheduleCol) {
            $query->orderBy('yks_bookings.reschedule_requested_at', 'asc');
        } else {
            $query->orderByDesc('yks_bookings.created_at');
        }

        $reservations = $query->paginate(10)->withQueryString();

        // Tentukan item yang ditampilkan pada panel Detail Reservasi di kanan
        $selectedBooking = null;
        if ($selectedCode) {
            $selectedBooking = DB::table('yks_bookings')
                ->join('yks_packages', 'yks_bookings.package_id', '=', 'yks_packages.id')
                ->select($selectCols)
                ->where('yks_bookings.booking_code', $selectedCode)
                ->first();
        }
        if (!$selectedBooking && $reservations->count() > 0) {
            $selectedBooking = $reservations->first();
        }

        // Info slot jadwal tujuan jika ada pengajuan ganti jadwal + riwayat pengajuan
        $requestedDateInfo = null;
        $rescheduleHistory = collect();
        if ($selectedBooking) {
            if (!empty($selectedBooking->reschedule_requested_date)) {
                $targetDate = substr((string) $selectedBooking->reschedule_requested_date, 0, 10);
                $schedulePath = storage_path('app/yks_schedules.json');
                $dailyCapacity = 12;
                $blockedReason = null;
                if (file_exists($schedulePath)) {
                    $cfg = json_decode(file_get_contents($schedulePath), true);
                    $dailyCapacity = (int) ($cfg['daily_capacity'] ?? 12);
                    $blockedReason = $cfg['blocked_dates'][$targetDate] ?? null;
                }
                $bookedOnTarget = DB::table('yks_bookings')
                    ->whereDate('trip_date', $targetDate)
                    ->where('payment_status', '!=', 'Dibatalkan')
                    ->where('id', '!=', $selectedBooking->id)
                    ->count();
                $requestedDateInfo = [
                    'date' => $targetDate,
                    'daily_capacity' => $dailyCapacity,
                    'booked' => $bookedOnTarget,
                    'remaining' => max(0, $dailyCapacity - $bookedOnTarget),
                    'blocked_reason' => $blockedReason,
                ];
            }

            if (Schema::hasTable('yks_reschedule_requests')) {
                $rescheduleHistory = DB::table('yks_reschedule_requests')
                    ->where('booking_id', $selectedBooking->id)
                    ->orderByDesc('created_at')
                    ->get();
            }
        }

        return view('admin.reservations.index', compact(
            'reservations',
            'selectedBooking',
            'status',
            'rescheduleFilter',
            'search',
            'counts',
            'requestedDateInfo',
            'rescheduleHistory'
        ));
    }

    /**
     * Detail Reservasi (Halaman Mandiri / Print View)
     */
    public function show($booking_code)
    {
        return redirect()->route('admin.reservations.index', ['select' => $booking_code]);
    }

    /**
     * Halaman Cetak Invoice / E-Tiket Resmi & Kirim WhatsApp Pelanggan
     */
    public function invoice($booking_code)
    {
        $booking = DB::table('yks_bookings')
            ->join('yks_packages', 'yks_bookings.package_id', '=', 'yks_packages.id')
            ->select(
                'yks_bookings.*',
                'yks_packages.name as package_name',
                'yks_packages.price as package_price',
                'yks_packages.duration as package_duration',
                'yks_packages.meeting_point as meeting_point'
            )
            ->where('yks_bookings.booking_code', $booking_code)
            ->first();

        if (!$booking) {
            abort(404, 'Data reservasi tidak ditemukan.');
        }

        $addons = collect();
        if (\Illuminate\Support\Facades\Schema::hasTable('yks_booking_addons')) {
            $addons = DB::table('yks_booking_addons')
                ->join('yks_addons', 'yks_booking_addons.addon_id', '=', 'yks_addons.id')
                ->select('yks_booking_addons.*', 'yks_addons.nama_addon')
                ->where('yks_booking_addons.booking_id', $booking->id)
                ->get();
        }

        $bankAccounts = \Illuminate\Support\Facades\Schema::hasTable('yks_bank_accounts')
            ? DB::table('yks_bank_accounts')->where('is_aktif', true)->get()
            : collect();

        return view('admin.reservations.invoice', compact('booking', 'addons', 'bankAccounts'));
    }

    /**
     * Ubah Status Reservasi
     */
    public function updateStatus(Request $request, $booking_code)
    {
        $validated = $request->validate([
            'payment_status' => 'required|in:Menunggu Pembayaran,Menunggu Verifikasi,Lunas,Dibatalkan',
        ]);

        DB::table('yks_bookings')
            ->where('booking_code', $booking_code)
            ->update([
                'payment_status' => $validated['payment_status'],
                'updated_at' => now(),
            ]);

        return redirect()
            ->route('admin.reservations.index', ['select' => $booking_code])
            ->with('success', "Status reservasi {$booking_code} berhasil diperbarui menjadi \"{$validated['payment_status']}\".");
    }

    /**
     * Unggah / Perbarui Bukti Pembayaran oleh Admin
     */
    public function uploadProof(Request $request, $booking_code)
    {
        $request->validate([
            'payment_proof' => 'required|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        $file = $request->file('payment_proof');
        $filename = 'BUKTI_' . $booking_code . '_' . time() . '.' . $file->getClientOriginalExtension();
        $uploadDir = public_path('uploads/bukti');
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }
        $file->move($uploadDir, $filename);

        DB::table('yks_bookings')->where('booking_code', $booking_code)->update([
            'payment_proof' => 'uploads/bukti/' . $filename,
            'updated_at' => now(),
        ]);

        return redirect()
            ->route('admin.reservations.index', ['select' => $booking_code])
            ->with('success', "Bukti pembayaran pesanan {$booking_code} berhasil diperbarui.");
    }

    /**
     * Setujui Pengajuan Ganti Jadwal Pelanggan & Kirim Notifikasi Sekaligus
     */
    public function approveReschedule(Request $request, $booking_code)
    {
        $booking = DB::table('yks_bookings')->where('booking_code', $booking_code)->first();
        if (!$booking) {
            abort(404);
        }

        if (($booking->reschedule_status ?? null) !== 'pending' || empty($booking->reschedule_requested_date)) {
            return redirect()
                ->route('admin.reservations.index', ['select' => $booking_code])
                ->with('warning', "Tidak ada pengajuan ganti jadwal yang menunggu persetujuan untuk {$booking_code}.");
        }

        $validated = $request->validate([
            'reschedule_admin_note' => 'nullable|string|max:500',
        ]);

        $targetDate = substr((string) $booking->reschedule_requested_date, 0, 10);
        $previousDate = substr((string) $booking->trip_date, 0, 10);

        // Cek ketersediaan tanggal tujuan di yks_schedules.json
        $schedulePath = storage_path('app/yks_schedules.json');
        $dailyCapacity = 12;
        if (file_exists($schedulePath)) {
            $cfg = json_decode(file_get_contents($schedulePath), true);
            $dailyCapacity = (int) ($cfg['daily_capacity'] ?? 12);
            $blockedDates = $cfg['blocked_dates'] ?? [];
            if (isset($blockedDates[$targetDate])) {
                return redirect()
                    ->route('admin.reservations.index', ['select' => $booking_code])
                    ->with('warning', "Tanggal tujuan {$targetDate} sedang diblokir ({$blockedDates[$targetDate]}). Silakan tolak pengajuan atau buka blokir tanggal terlebih dahulu.");
            }
        }

        $oldFormatted = Carbon::parse($previousDate)->translatedFormat('d M Y');
        $newFormatted = Carbon::parse($targetDate)->translatedFormat('d M Y');
        $adminNote = trim((string) ($validated['reschedule_admin_note'] ?? ''))
            ?: "Pengajuan ganti jadwal Anda ke {$newFormatted} telah disetujui oleh Admin YKS.";

        $timestamp = now()->format('d/m/Y H:i');
        $logLine = "\n[Ganti Jadwal Disetujui Admin: {$oldFormatted} -> {$newFormatted} pada {$timestamp} | Pesan: {$adminNote}]";

        $conflictError = DB::transaction(function () use ($booking, $targetDate, $previousDate, $dailyCapacity, $adminNote, $logLine) {
            $locked = DB::table('yks_bookings')->where('id', $booking->id)->lockForUpdate()->first();
            if (!$locked || ($locked->reschedule_status ?? null) !== 'pending') {
                return 'Pengajuan ganti jadwal sudah diproses sebelumnya.';
            }

            $bookedOnTarget = DB::table('yks_bookings')
                ->whereDate('trip_date', $targetDate)
                ->where('payment_status', '!=', 'Dibatalkan')
                ->where('id', '!=', $locked->id)
                ->lockForUpdate()
                ->count();

            if ($bookedOnTarget >= $dailyCapacity) {
                return "Kuota pada tanggal {$targetDate} sudah penuh ({$dailyCapacity} slot).";
            }

            DB::table('yks_bookings')->where('id', $locked->id)->update([
                'reschedule_previous_date' => $previousDate,
                'trip_date' => $targetDate,
                'reschedule_status' => 'approved',
                'reschedule_admin_note' => $adminNote,
                'reschedule_responded_at' => now(),
                'reschedule_admin_id' => auth()->id(),
                'notes' => trim(($locked->notes ?? '') . $logLine),
                'updated_at' => now(),
            ]);

            if (Schema::hasTable('yks_reschedule_requests')) {
                DB::table('yks_reschedule_requests')
                    ->where('booking_id', $locked->id)
                    ->where('status', 'pending')
                    ->update([
                        'status' => 'approved',
                        'admin_note' => $adminNote,
                        'admin_id' => auth()->id(),
                        'responded_at' => now(),
                        'updated_at' => now(),
                    ]);
            }

            if (Schema::hasTable('yks_booking_units')) {
                DB::table('yks_booking_units')
                    ->where('booking_id', $locked->id)
                    ->update(['trip_date' => $targetDate, 'updated_at' => now()]);
            }

            return null;
        });

        if ($conflictError) {
            return redirect()
                ->route('admin.reservations.index', ['select' => $booking_code])
                ->with('warning', $conflictError);
        }

        // Kirim notifikasi email (jika mailer aktif/log) tanpa mengganggu alur
        $this->sendRescheduleEmailNotification($booking, 'Disetujui', $oldFormatted, $newFormatted, $adminNote);

        $waMessage = "Halo Kak {$booking->customer_name}, pengajuan ganti jadwal untuk kode booking *{$booking->booking_code}* dari tanggal *{$oldFormatted}* ke *{$newFormatted}* telah *DISETUJUI* oleh Admin Yuk Keliling Sentul.\n\nCatatan Admin: {$adminNote}\n\nLihat status terbaru di: " . route('booking.track', ['kode' => $booking->booking_code]);
        $waUrl = $this->buildWhatsAppUrl($booking->customer_phone, $waMessage);

        return redirect()
            ->route('admin.reservations.index', ['select' => $booking_code])
            ->with('success', "Perubahan jadwal {$booking_code} ke {$newFormatted} DISETUJUI & notifikasi telah dikirim ke {$booking->customer_name} di halaman Lacak Pesanan.")
            ->with('wa_notify_url', $waUrl)
            ->with('wa_notify_label', "Kirim Notifikasi WA ke {$booking->customer_name}");
    }

    /**
     * Tolak Pengajuan Ganti Jadwal Pelanggan & Kirim Notifikasi Sekaligus
     */
    public function rejectReschedule(Request $request, $booking_code)
    {
        $booking = DB::table('yks_bookings')->where('booking_code', $booking_code)->first();
        if (!$booking) {
            abort(404);
        }

        if (($booking->reschedule_status ?? null) !== 'pending' || empty($booking->reschedule_requested_date)) {
            return redirect()
                ->route('admin.reservations.index', ['select' => $booking_code])
                ->with('warning', "Tidak ada pengajuan ganti jadwal yang menunggu persetujuan untuk {$booking_code}.");
        }

        $validated = $request->validate([
            'reschedule_admin_note' => 'required|string|max:500',
        ], [
            'reschedule_admin_note.required' => 'Mohon tulis alasan penolakan / pesan notifikasi untuk pelanggan sebelum menolak pengajuan.',
        ]);

        $adminNote = trim($validated['reschedule_admin_note']);
        $currentDate = substr((string) $booking->trip_date, 0, 10);
        $targetDate = substr((string) $booking->reschedule_requested_date, 0, 10);
        $oldFormatted = Carbon::parse($currentDate)->translatedFormat('d M Y');
        $targetFormatted = Carbon::parse($targetDate)->translatedFormat('d M Y');
        $timestamp = now()->format('d/m/Y H:i');
        $logLine = "\n[Ganti Jadwal Ditolak Admin: Pengajuan {$targetFormatted} ditolak pada {$timestamp} | Alasan: {$adminNote}]";

        DB::transaction(function () use ($booking, $adminNote, $logLine) {
            $locked = DB::table('yks_bookings')->where('id', $booking->id)->lockForUpdate()->first();
            if (!$locked || ($locked->reschedule_status ?? null) !== 'pending') {
                return;
            }

            DB::table('yks_bookings')->where('id', $locked->id)->update([
                'reschedule_status' => 'rejected',
                'reschedule_admin_note' => $adminNote,
                'reschedule_responded_at' => now(),
                'reschedule_admin_id' => auth()->id(),
                'notes' => trim(($locked->notes ?? '') . $logLine),
                'updated_at' => now(),
            ]);

            if (Schema::hasTable('yks_reschedule_requests')) {
                DB::table('yks_reschedule_requests')
                    ->where('booking_id', $locked->id)
                    ->where('status', 'pending')
                    ->update([
                        'status' => 'rejected',
                        'admin_note' => $adminNote,
                        'admin_id' => auth()->id(),
                        'responded_at' => now(),
                        'updated_at' => now(),
                    ]);
            }
        });

        $this->sendRescheduleEmailNotification($booking, 'Ditolak', $oldFormatted, $targetFormatted, $adminNote);

        $waMessage = "Halo Kak {$booking->customer_name}, pengajuan ganti jadwal untuk kode booking *{$booking->booking_code}* ke tanggal *{$targetFormatted}* belum dapat disetujui oleh Admin YKS.\n\nAlasan / Catatan Admin: {$adminNote}\nJadwal trip aktif Anda tetap pada *{$oldFormatted}*.\n\nPantau detail reservasi: " . route('booking.track', ['kode' => $booking->booking_code]);
        $waUrl = $this->buildWhatsAppUrl($booking->customer_phone, $waMessage);

        return redirect()
            ->route('admin.reservations.index', ['select' => $booking_code])
            ->with('warning', "Pengajuan ganti jadwal {$booking_code} DITOLAK. Jadwal tetap {$oldFormatted} dan notifikasi telah dikirim ke {$booking->customer_name}.")
            ->with('wa_notify_url', $waUrl)
            ->with('wa_notify_label', "Kirim Notifikasi WA ke {$booking->customer_name}");
    }

    private function buildWhatsAppUrl(?string $phone, string $message): ?string
    {
        $digits = preg_replace('/[^0-9]/', '', (string) $phone);
        if (empty($digits)) {
            return null;
        }
        $waNum = preg_replace('/^0/', '62', $digits);

        return 'https://wa.me/' . $waNum . '?text=' . rawurlencode($message);
    }

    private function sendRescheduleEmailNotification(object $booking, string $decision, string $oldFormatted, string $targetFormatted, string $adminNote): void
    {
        if (empty($booking->customer_email)) {
            return;
        }

        try {
            $subject = "[Yuk Keliling Sentul] Pengajuan Ganti Jadwal {$booking->booking_code} {$decision}";
            $body = "Halo {$booking->customer_name},\n\n"
                . "Pengajuan perubahan jadwal untuk kode booking {$booking->booking_code} "
                . ($decision === 'Disetujui'
                    ? "telah DISETUJUI dari {$oldFormatted} menjadi {$targetFormatted}."
                    : "belum dapat disetujui untuk tanggal {$targetFormatted}. Jadwal keberangkatan Anda tetap pada {$oldFormatted}.")
                . "\n\nCatatan Admin YKS:\n{$adminNote}\n\n"
                . "Cek status terbaru di: " . route('booking.track', ['kode' => $booking->booking_code]) . "\n\n"
                . "Terima kasih,\nTim Yuk Keliling Sentul";

            Mail::raw($body, function ($msg) use ($booking, $subject) {
                $msg->to($booking->customer_email, $booking->customer_name)->subject($subject);
            });
        } catch (\Throwable $e) {
            // Abaikan error transport email lokal agar alur approval tetap berjalan lancar
        }
    }
}
