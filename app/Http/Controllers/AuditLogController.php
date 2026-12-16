<?php

namespace App\Http\Controllers;

use App\Exports\TabelExport;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AuditLogController extends Controller
{
    private function kueri(Request $request)
    {
        return AuditLog::query()
            ->when($request->filled('pengguna'), fn ($q) => $q->where('email_pengguna', 'like', '%'.$request->input('pengguna').'%'))
            ->when($request->filled('aksi'), fn ($q) => $q->where('aksi', $request->input('aksi')))
            ->when($request->filled('entitas'), fn ($q) => $q->where('nama_entitas', $request->input('entitas')))
            ->when($request->filled('dari'), fn ($q) => $q->where('waktu', '>=', $request->input('dari')))
            ->when($request->filled('sampai'), fn ($q) => $q->where('waktu', '<=', $request->input('sampai').' 23:59:59'))
            ->when($request->filled('cari'), fn ($q) => $q->where(fn ($w) => $w
                ->where('ringkasan_record', 'like', '%'.$request->input('cari').'%')
                ->orWhere('nama_pengguna', 'like', '%'.$request->input('cari').'%')))
            ->latest('waktu');
    }

    public function index(Request $request): View
    {
        Gate::authorize('lihat-audit-log');

        return view('audit.index', [
            'log' => $this->kueri($request)->paginate(25)->withQueryString(),
            'entitas' => AuditLog::distinct()->orderBy('nama_entitas')->pluck('nama_entitas'),
        ]);
    }

    public function ekspor(Request $request): BinaryFileResponse
    {
        Gate::authorize('lihat-audit-log');
        $baris = $this->kueri($request)->get()->map(fn ($l) => [
            $l->waktu->format('Y-m-d H:i:s'), $l->nama_pengguna, $l->email_pengguna, $l->peran,
            $l->aksi, $l->nama_entitas, $l->id_record, $l->ringkasan_record, $l->data_sebelum, $l->data_sesudah,
        ])->all();
        AuditLog::catat('Ekspor', 'AuditLog', null, 'Ekspor log audit ('.count($baris).' baris)');

        return Excel::download(new TabelExport(
            ['Waktu', 'Pengguna', 'Email', 'Peran', 'Aksi', 'Entitas', 'ID Record', 'Ringkasan', 'Data Sebelum', 'Data Sesudah'],
            $baris), 'log-audit.xlsx');
    }
}
