<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dokumen_pegawais', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pegawai_id')->constrained('pegawais')->cascadeOnDelete();
            $table->enum('jenis_dokumen', ['Ijazah', 'Transkrip Nilai', 'SK CPNS', 'SK PNS',
                'SK Kenaikan Pangkat', 'SK Jabatan', 'Sertifikat Diklat', 'KTP',
                'Kartu Keluarga', 'NPWP', 'Karpeg', 'SKP', 'Lainnya'])->index();
            $table->string('nomor_dokumen')->nullable();
            $table->date('tanggal_terbit')->nullable();
            $table->date('tanggal_kedaluwarsa')->nullable()->index();
            $table->string('file_dokumen')->nullable();
            $table->boolean('sudah_diverifikasi')->default(false);
            $table->string('diverifikasi_oleh')->nullable();
            $table->date('tanggal_verifikasi')->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('kategori_asets', function (Blueprint $table) {
            $table->id();
            $table->string('kode_kategori', 30)->unique();
            $table->string('nama_kategori');
            $table->enum('kelompok_bmn', ['Tanah', 'Peralatan dan Mesin', 'Gedung dan Bangunan',
                'Jalan Irigasi dan Jaringan', 'Aset Tetap Lainnya', 'Aset Tak Berwujud'])->index();
            $table->unsignedInteger('umur_ekonomis_tahun')->default(5);
            $table->enum('metode_penyusutan', ['Garis Lurus', 'Saldo Menurun', 'Tanpa Penyusutan'])
                ->default('Garis Lurus');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('asets', function (Blueprint $table) {
            $table->id();
            $table->string('kode_aset', 40)->unique();
            $table->string('nomor_registrasi', 60)->nullable();
            $table->string('nama_aset');
            $table->foreignId('kategori_id')->constrained('kategori_asets');
            $table->string('merk')->nullable();
            $table->string('tipe_model')->nullable();
            $table->string('nomor_seri')->nullable();
            $table->unsignedSmallInteger('tahun_perolehan')->nullable()->index();
            $table->date('tanggal_perolehan')->nullable();
            $table->enum('sumber_dana', ['APBN', 'APBD', 'Hibah', 'Swadaya', 'Lainnya'])->default('APBN')->index();
            $table->decimal('nilai_perolehan', 18, 2);
            $table->decimal('nilai_buku', 18, 2)->default(0);
            $table->enum('kondisi', ['Baik', 'Rusak Ringan', 'Rusak Berat'])->default('Baik')->index();
            $table->enum('status_aset', ['Tersedia', 'Digunakan', 'Dipinjam', 'Dalam Perbaikan', 'Dihapuskan'])
                ->default('Tersedia')->index();
            $table->foreignId('unit_kerja_id')->constrained('unit_kerjas');
            $table->string('lokasi_detail')->nullable();
            $table->foreignId('penanggung_jawab_id')->nullable()->constrained('pegawais')->nullOnDelete();
            $table->string('foto_aset')->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['unit_kerja_id', 'status_aset']);
            $table->index(['kategori_id', 'kondisi']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asets');
        Schema::dropIfExists('kategori_asets');
        Schema::dropIfExists('dokumen_pegawais');
    }
};
