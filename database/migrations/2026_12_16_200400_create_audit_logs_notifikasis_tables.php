<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('email_pengguna')->nullable()->index();
            $table->string('nama_pengguna')->nullable();
            $table->string('peran')->nullable();
            $table->enum('aksi', ['Buat', 'Ubah', 'Hapus', 'Lihat Detail', 'Ekspor',
                'Setujui', 'Tolak', 'Masuk', 'Keluar'])->index();
            $table->string('nama_entitas')->index();
            $table->string('id_record')->nullable();
            $table->string('ringkasan_record')->nullable();
            $table->longText('data_sebelum')->nullable();
            $table->longText('data_sesudah')->nullable();
            $table->timestamp('waktu')->useCurrent()->index();
            $table->string('ip_address', 45)->nullable();
        });

        Schema::create('notifikasis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('judul');
            $table->text('pesan');
            $table->string('tautan')->nullable();
            $table->timestamp('dibaca_pada')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'dibaca_pada']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifikasis');
        Schema::dropIfExists('audit_logs');
    }
};
