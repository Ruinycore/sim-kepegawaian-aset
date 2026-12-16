<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unit_kerjas', function (Blueprint $table) {
            $table->id();
            $table->string('kode_unit', 30)->unique();
            $table->string('nama_unit');
            $table->foreignId('parent_unit_id')->nullable()->constrained('unit_kerjas')->nullOnDelete();
            $table->enum('tipe_unit', ['Direktorat', 'Bagian', 'Subbagian', 'Seksi', 'UPT']);
            $table->unsignedBigInteger('kepala_unit_id')->nullable(); // FK ditambah setelah pegawais ada
            $table->string('lokasi')->nullable();
            $table->boolean('status_aktif')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('jabatans', function (Blueprint $table) {
            $table->id();
            $table->string('kode_jabatan', 30)->unique();
            $table->string('nama_jabatan');
            $table->enum('jenis_jabatan', ['Struktural', 'Fungsional', 'Pelaksana']);
            $table->enum('eselon', ['I.a', 'I.b', 'II.a', 'II.b', 'III.a', 'III.b', 'IV.a', 'IV.b', 'Non-Eselon'])
                ->default('Non-Eselon');
            $table->decimal('tunjangan_jabatan', 15, 2)->default(0);
            $table->unsignedInteger('kuota_formasi')->default(0);
            $table->text('deskripsi_tugas')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('pegawais', function (Blueprint $table) {
            $table->id();
            // Identitas
            $table->string('nip', 18)->unique();
            $table->string('nama_lengkap');
            $table->string('gelar_depan', 50)->nullable();
            $table->string('gelar_belakang', 50)->nullable();
            $table->string('nik', 16)->nullable()->unique();
            $table->string('tempat_lahir')->nullable();
            $table->date('tanggal_lahir');
            $table->enum('jenis_kelamin', ['Laki-laki', 'Perempuan'])->nullable();
            $table->enum('agama', ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Khonghucu'])->nullable();
            $table->enum('status_pernikahan', ['Belum Kawin', 'Kawin', 'Cerai Hidup', 'Cerai Mati'])->nullable();
            $table->text('alamat')->nullable();
            $table->string('email')->nullable();
            $table->string('no_hp', 30)->nullable();
            $table->string('foto')->nullable();
            // Kepegawaian
            $table->foreignId('unit_kerja_id')->constrained('unit_kerjas');
            $table->foreignId('jabatan_id')->constrained('jabatans');
            $table->enum('status_kepegawaian', ['PNS', 'PPPK', 'Honorer', 'Kontrak'])->default('PNS')->index();
            $table->enum('golongan', ['I/a', 'I/b', 'I/c', 'I/d', 'II/a', 'II/b', 'II/c', 'II/d',
                'III/a', 'III/b', 'III/c', 'III/d', 'IV/a', 'IV/b', 'IV/c', 'IV/d', 'IV/e'])->nullable()->index();
            $table->string('pangkat')->nullable();
            $table->date('tmt_cpns')->nullable();
            $table->date('tmt_pns')->nullable();
            $table->date('tmt_golongan')->nullable();
            $table->unsignedInteger('masa_kerja_tahun')->default(0);
            $table->unsignedInteger('masa_kerja_bulan')->default(0);
            $table->enum('status_aktif', ['Aktif', 'Cuti', 'Tugas Belajar', 'Pensiun', 'Mutasi Keluar', 'Nonaktif'])
                ->default('Aktif')->index();
            $table->date('tanggal_pensiun')->nullable()->index();
            // Pendidikan & keuangan
            $table->enum('pendidikan_terakhir', ['SD', 'SMP', 'SMA/SMK', 'D1', 'D2', 'D3', 'D4', 'S1', 'S2', 'S3'])->nullable();
            $table->string('jurusan')->nullable();
            $table->string('nama_institusi')->nullable();
            $table->unsignedSmallInteger('tahun_lulus')->nullable();
            $table->string('npwp', 30)->nullable();
            $table->string('nama_bank')->nullable();
            $table->string('nomor_rekening', 40)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['unit_kerja_id', 'status_aktif']);
            $table->index(['jabatan_id', 'golongan']);
        });

        Schema::table('unit_kerjas', function (Blueprint $table) {
            $table->foreign('kepala_unit_id')->references('id')->on('pegawais')->nullOnDelete();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->enum('peran_aplikasi', ['Superadmin', 'Admin Kepegawaian', 'Admin Aset',
                'Pimpinan Unit', 'Operator', 'Pegawai'])->default('Pegawai')->index()->after('email');
            $table->foreignId('unit_kerja_id')->nullable()->after('peran_aplikasi')
                ->constrained('unit_kerjas')->nullOnDelete();
            $table->foreignId('pegawai_id')->nullable()->unique()->after('unit_kerja_id')
                ->constrained('pegawais')->nullOnDelete();
            $table->boolean('akun_aktif')->default(true)->after('pegawai_id');
            $table->timestamp('terakhir_akses_at')->nullable()->after('akun_aktif');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('unit_kerja_id');
            $table->dropConstrainedForeignId('pegawai_id');
            $table->dropColumn(['peran_aplikasi', 'akun_aktif', 'terakhir_akses_at']);
        });
        Schema::table('unit_kerjas', function (Blueprint $table) {
            $table->dropForeign(['kepala_unit_id']);
        });
        Schema::dropIfExists('pegawais');
        Schema::dropIfExists('jabatans');
        Schema::dropIfExists('unit_kerjas');
    }
};
