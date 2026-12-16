<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\UploadedFile;

abstract class Controller
{
    use AuthorizesRequests;

    /** Simpan foto, perkecil maks 600x600 via GD. */
    protected function simpanFoto(UploadedFile $file, string $folder): string
    {
        $path = $file->store($folder, 'public');
        $penuh = storage_path('app/public/'.$path);
        $info = @getimagesize($penuh);
        if ($info && ($info[0] > 600 || $info[1] > 600)) {
            $sumber = match ($info[2]) {
                IMAGETYPE_JPEG => @imagecreatefromjpeg($penuh),
                IMAGETYPE_PNG => @imagecreatefrompng($penuh),
                default => null,
            };
            if ($sumber) {
                $skala = min(600 / $info[0], 600 / $info[1]);
                $baru = imagescale($sumber, (int) ($info[0] * $skala), (int) ($info[1] * $skala));
                if ($info[2] === IMAGETYPE_PNG) {
                    imagepng($baru, $penuh);
                } else {
                    imagejpeg($baru, $penuh, 85);
                }
            }
        }

        return $path;
    }

    protected function simpanBerkas(UploadedFile $file, string $folder): string
    {
        return $file->store($folder, 'public');
    }

    /** Aturan unggahan: PDF/JPG/PNG maks 5 MB (Prompt 6). */
    protected function aturanBerkas(bool $wajib = false): array
    {
        return [$wajib ? 'required' : 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'];
    }

    protected function aturanFoto(): array
    {
        return ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'];
    }
}
