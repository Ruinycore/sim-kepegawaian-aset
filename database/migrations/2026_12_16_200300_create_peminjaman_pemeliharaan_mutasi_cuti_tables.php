<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('peminjaman_asets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aset_id')->constrained('asets')->cascadeOnDelete();
            $table->foreignId('peminjam_id')->constrained('pegawais')->cascadeOnDelete();
            $table->date('tanggal_pinjam');
            $table->date('tanggal_rencana_kembali');
            $table->date('tanggal_kembali_aktual')->nullable();
            $table->text('keperluan');
            $table->enum('kondisi_saat_pinjam', ['Baik', 'Rusak Ringan', 'Rusak Berat'])->default('Baik');
            $table->enum('kondisi_saat_kembali', ['Baik', 'Rusak Ringan', 'Rusak Berat', 'Hilang'])->nullable();
            $table->enum('status_peminjaman', ['Diajukan', 'Disetujui', 'Ditolak', 'Dipinjam',
                'Dikembalikan', 'Terlambat', 'Hilang'])->default('Diajukan')->index();
            $table->string('disetujui_oleh')->nullable();
            $table->date('tanggal_persetujuan')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status_peminjaman', 'tanggal_rencana_kembali']);
        });

        Schema::create('pemeliharaan_asets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aset_id')->constrained('asets')->cascadeOnDelete();
            $table->enum('jenis_pemeliharaan', ['Preventif', 'Korektif', 'Kalibrasi'])->index();
            $table->date('tanggal_mulai')->nullable()->index();
            $table->date('tanggal_selesai')->nullable();
            $table->text('deskripsi_kerusakan')->nullable();
            $table->text('tindakan_perbaikan')->nullable();
            $table->string('nama_vendor')->nullable();
            $table->decimal('biaya', 18, 2)->default(0);
            $table->enum('sumber_dana', ['APBN', 'APBD', 'Hibah', 'Swadaya'])->default('APBN');
            $table->enum('status_pemeliharaan', ['Dijadwalkan', 'Sedang Dikerjakan', 'Selesai', 'Dibatalkan'])
                ->default('Dijadwalkan')->index();
            $table->string('file_bukti')->nullable();
            $table->foreignId('dilaporkan_oleh_id')->nullable()->constrained('pegawais')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('riwayat_mutasis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pegawai_id')->constrained('pegawais')->cascadeOnDelete();
            $table->enum('jenis_mutasi', ['Mutasi Unit Kerja', 'Promosi Jabatan', 'Demosi', 'Rotasi',
                'Kenaikan Pangkat', 'Kenaikan Gaji Berkala', 'Pensiun'])->index();
            $table->foreignId('unit_asal_id')->nullable()->constrained('unit_kerjas')->nullOnDelete();
            $table->foreignId('unit_tujuan_id')->nullable()->constrained('unit_kerjas')->nullOnDelete();
            $table->foreignId('jabatan_asal_id')->nullable()->constrained('jabatans')->nullOnDelete();
            $table->foreignId('jabatan_tujuan_id')->nullable()->constrained('jabatans')->nullOnDelete();
            $table->string('golongan_asal', 10)->nullable();
            $table->string('golongan_tujuan', 10)->nullable();
            $table->date('tmt');
            $table->string('nomor_sk')->nullable();
            $table->date('tanggal_sk')->nullable();
            $table->string('file_sk')->nullable();
            $table->text('alasan');
            $table->enum('status_pengajuan', ['Draft', 'Diajukan', 'Disetujui Pimpinan Unit',
                'Disetujui Kepegawaian', 'Ditolak', 'Dibatalkan'])->default('Draft')->index();
            $table->string('diajukan_oleh')->nullable();
            $table->date('tanggal_pengajuan')->nullable();
            $table->string('disetujui_pimpinan_oleh')->nullable();
            $table->date('tanggal_persetujuan_pimpinan')->nullable();
            $table->string('disetujui_kepegawaian_oleh')->nullable();
            $table->date('tanggal_persetujuan_kepegawaian')->nullable();
            $table->text('catatan_penolakan')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('pengajuan_cutis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pegawai_id')->constrained('pegawais')->cascadeOnDelete();
            $table->enum('jenis_cuti', ['Cuti Tahunan', 'Cuti Sakit', 'Cuti Melahirkan', 'Cuti Besar',
                'Cuti Alasan Penting', 'Cuti di Luar Tanggungan Negara'])->index();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->unsignedInteger('jumlah_hari_kerja')->default(0);
            $table->text('alasan');
            $table->string('alamat_selama_cuti')->nullable();
            $table->string('kontak_darurat', 50)->nullable();
            $table->string('file_pendukung')->nullable();
            $table->integer('sisa_cuti_sebelum')->nullable();
            $table->integer('sisa_cuti_sesudah')->nullable();
            $table->enum('status_pengajuan', ['Draft', 'Diajukan', 'Disetujui Atasan Langsung',
                'Disetujui Kepegawaian', 'Ditolak', 'Dibatalkan'])->default('Draft')->index();
            $table->string('pejabat_penyetuju')->nullable();
            $table->date('tanggal_persetujuan')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['pegawai_id', 'status_pengajuan', 'tanggal_mulai']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_cutis');
        Schema::dropIfExists('riwayat_mutasis');
        Schema::dropIfExists('pemeliharaan_asets');
        Schema::dropIfExists('peminjaman_asets');
    }
};
