<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pegawais', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('nip', 30)->unique();
            $table->string('nama');
            $table->string('email')->unique();
            $table->string('telepon', 30)->nullable();
            $table->string('jabatan');
            $table->string('departemen')->index();
            $table->date('tanggal_lahir');
            $table->date('tanggal_masuk');
            $table->enum('status', ['aktif', 'cuti', 'nonaktif'])->default('aktif')->index();
            $table->string('foto')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['departemen', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pegawais');
    }
};
