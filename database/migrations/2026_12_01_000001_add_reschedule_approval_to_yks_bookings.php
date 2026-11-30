<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tambah kolom workflow persetujuan ganti jadwal (reschedule) pada yks_bookings
        Schema::table('yks_bookings', function (Blueprint $table) {
            if (!Schema::hasColumn('yks_bookings', 'reschedule_status')) {
                $table->string('reschedule_status', 30)->nullable()->after('reservation_status');
            }
            if (!Schema::hasColumn('yks_bookings', 'reschedule_requested_date')) {
                $table->date('reschedule_requested_date')->nullable()->after('reschedule_status');
            }
            if (!Schema::hasColumn('yks_bookings', 'reschedule_previous_date')) {
                $table->date('reschedule_previous_date')->nullable()->after('reschedule_requested_date');
            }
            if (!Schema::hasColumn('yks_bookings', 'reschedule_reason')) {
                $table->text('reschedule_reason')->nullable()->after('reschedule_previous_date');
            }
            if (!Schema::hasColumn('yks_bookings', 'reschedule_admin_note')) {
                $table->text('reschedule_admin_note')->nullable()->after('reschedule_reason');
            }
            if (!Schema::hasColumn('yks_bookings', 'reschedule_requested_at')) {
                $table->dateTime('reschedule_requested_at')->nullable()->after('reschedule_admin_note');
            }
            if (!Schema::hasColumn('yks_bookings', 'reschedule_responded_at')) {
                $table->dateTime('reschedule_responded_at')->nullable()->after('reschedule_requested_at');
            }
            if (!Schema::hasColumn('yks_bookings', 'reschedule_admin_id')) {
                $table->unsignedBigInteger('reschedule_admin_id')->nullable()->after('reschedule_responded_at');
            }
        });

        // 2. Tabel riwayat pengajuan ganti jadwal (1:N audit trail)
        if (!Schema::hasTable('yks_reschedule_requests')) {
            Schema::create('yks_reschedule_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('booking_id')->constrained('yks_bookings')->cascadeOnDelete();
                $table->date('old_trip_date');
                $table->date('new_trip_date');
                $table->text('reason')->nullable();
                $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
                $table->text('admin_note')->nullable();
                $table->unsignedBigInteger('admin_id')->nullable();
                $table->dateTime('responded_at')->nullable();
                $table->timestamps();
            });
        }

        // 3. Pastikan paket Jeep menggunakan satuan per_unit (harga per paket, maks 4 orang)
        if (Schema::hasColumn('yks_packages', 'satuan_harga')) {
            DB::table('yks_packages')
                ->where(function ($q) {
                    $q->where('name', 'like', '%Jeep%')
                      ->orWhere('slug', 'like', '%jeep%');
                })
                ->update([
                    'satuan_harga' => 'per_unit',
                    'kapasitas_peserta' => 4,
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('yks_reschedule_requests');

        Schema::table('yks_bookings', function (Blueprint $table) {
            $cols = [
                'reschedule_status',
                'reschedule_requested_date',
                'reschedule_previous_date',
                'reschedule_reason',
                'reschedule_admin_note',
                'reschedule_requested_at',
                'reschedule_responded_at',
                'reschedule_admin_id',
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('yks_bookings', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
