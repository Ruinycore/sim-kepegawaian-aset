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
            $table->foreignId('pegawai_id')->constrained('pegawais')->cascadeOnDelete();
            $table->date('tanggal_pinjam');
            $table->date('tanggal_kembali_rencana')->nullable();
            $table->date('tanggal_kembali')->nullable();
            $table->string('kondisi_saat_pinjam')->default('baik');
            $table->string('kondisi_saat_kembali')->nullable();
            $table->enum('status', ['dipinjam', 'dikembalikan'])->default('dipinjam')->index();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index(['status', 'tanggal_kembali_rencana']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('peminjaman_asets');
    }
};
