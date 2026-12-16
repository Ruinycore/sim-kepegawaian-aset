<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asets', function (Blueprint $table) {
            $table->id();
            $table->string('kode_aset', 40)->unique();
            $table->string('nama');
            $table->string('kategori')->index();
            $table->string('merek')->nullable();
            $table->string('nomor_seri')->nullable();
            $table->date('tanggal_perolehan');
            $table->decimal('harga_perolehan', 15, 2);
            $table->unsignedTinyInteger('masa_manfaat_tahun');
            $table->decimal('nilai_residu', 15, 2)->default(0);
            $table->enum('kondisi', ['baik', 'rusak_ringan', 'rusak_berat'])->default('baik')->index();
            $table->enum('status', ['tersedia', 'dipakai', 'maintenance', 'dihapus'])->default('tersedia')->index();
            $table->string('lokasi')->nullable();
            $table->foreignId('pegawai_id')->nullable()->constrained('pegawais')->nullOnDelete();
            $table->text('keterangan')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['kategori', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asets');
    }
};
