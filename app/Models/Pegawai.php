<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pegawai extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['nip', 'nama_lengkap', 'gelar_depan', 'gelar_belakang', 'nik', 'tempat_lahir', 'tanggal_lahir',
        'jenis_kelamin', 'agama', 'status_pernikahan', 'alamat', 'email', 'no_hp', 'foto', 'unit_kerja_id', 'jabatan_id',
        'status_kepegawaian', 'golongan', 'pangkat', 'tmt_cpns', 'tmt_pns', 'tmt_golongan', 'masa_kerja_tahun',
        'masa_kerja_bulan', 'status_aktif', 'tanggal_pensiun', 'pendidikan_terakhir', 'jurusan', 'nama_institusi',
        'tahun_lulus', 'npwp', 'nama_bank', 'nomor_rekening'];

    protected function casts(): array
    {
        return ['tanggal_lahir' => 'date', 'tmt_cpns' => 'date', 'tmt_pns' => 'date', 'tmt_golongan' => 'date', 'tanggal_pensiun' => 'date'];
    }

    protected static function booted(): void
    {
        static::saving(function (Pegawai $p) {
            // Masa kerja otomatis dari TMT CPNS.
            if ($p->tmt_cpns) {
                $d = Carbon::parse($p->tmt_cpns)->diff(Carbon::today());
                $p->masa_kerja_tahun = $d->y;
                $p->masa_kerja_bulan = $d->m;
            }
            // Pensiun: 58 Pelaksana/Fungsional, 60 Struktural eselon II ke atas.
            if ($p->tanggal_lahir) {
                $jabatan = $p->relationLoaded('jabatan') ? $p->jabatan : Jabatan::find($p->jabatan_id);
                $usia = ($jabatan && $jabatan->jenis_jabatan === 'Struktural'
                    && in_array($jabatan->eselon, ['I.a', 'I.b', 'II.a', 'II.b'], true)) ? 60 : 58;
                $p->tanggal_pensiun = Carbon::parse($p->tanggal_lahir)->addYears($usia);
            }
        });
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class, 'unit_kerja_id');
    }

    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class, 'jabatan_id');
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'pegawai_id');
    }

    public function dokumen(): HasMany
    {
        return $this->hasMany(DokumenPegawai::class, 'pegawai_id');
    }

    public function asetDipegang(): HasMany
    {
        return $this->hasMany(Aset::class, 'penanggung_jawab_id');
    }

    public function peminjaman(): HasMany
    {
        return $this->hasMany(PeminjamanAset::class, 'peminjam_id');
    }

    public function riwayatMutasi(): HasMany
    {
        return $this->hasMany(RiwayatMutasi::class, 'pegawai_id');
    }

    public function pengajuanCuti(): HasMany
    {
        return $this->hasMany(PengajuanCuti::class, 'pegawai_id');
    }

    public function getNamaDenganGelarAttribute(): string
    {
        return trim(($this->gelar_depan ? $this->gelar_depan.' ' : '').$this->nama_lengkap
            .($this->gelar_belakang ? ', '.$this->gelar_belakang : ''));
    }

    public function umur(): int
    {
        return $this->tanggal_lahir->age;
    }

    public function masaKerja(): string
    {
        return $this->masa_kerja_tahun.' tahun '.$this->masa_kerja_bulan.' bulan';
    }

    public function pensiunDalamBulan(int $bulan): bool
    {
        return $this->tanggal_pensiun && $this->tanggal_pensiun->between(Carbon::today(), Carbon::today()->addMonths($bulan));
    }

    /** Data sensitif tersamar kecuali Superadmin/Admin Kepegawaian. */
    public function tersamar(?string $nilai): ?string
    {
        if (! $nilai) {
            return null;
        }
        $u = auth()->user();
        if ($u && ($u->isSuperadmin() || $u->isAdminKepegawaian())) {
            return $nilai;
        }

        return '•••• '.substr($nilai, -4);
    }

    public function scopeCari(Builder $q, ?string $kata): Builder
    {
        return $q->when($kata, fn (Builder $w) => $w->where(fn (Builder $x) => $x
            ->where('nama_lengkap', 'like', "%{$kata}%")->orWhere('nip', 'like', "%{$kata}%")));
    }

    /** Pembatasan data per peran di level kueri. */
    public function scopeTerlihatOleh(Builder $q, User $u): Builder
    {
        return match (true) {
            $u->isSuperadmin(), $u->isAdminKepegawaian(), $u->isAdminAset() => $q,
            $u->isPimpinanUnit(), $u->isOperator() => $q->whereIn('unit_kerja_id', $u->unitIds()),
            default => $q->where('id', $u->pegawai_id ?? 0),
        };
    }
}
