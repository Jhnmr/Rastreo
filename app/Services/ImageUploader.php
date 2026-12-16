<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

/**
 * Guarda fotos re-codificándolas: se reducen, se convierten a WebP y se pierden los metadatos
 * (ubicación GPS de la cámara, etc.) y cualquier contenido extra del archivo.
 */
class ImageUploader
{
    public function store(UploadedFile $file, string $folder, int $maxSize = 1600, string $disk = 'local'): string
    {
        $image = (new ImageManager(new Driver))->decodePath($file->getRealPath());
        $image->scaleDown($maxSize, $maxSize);

        $path = trim($folder, '/').'/'.Str::random(32).'.webp';
        Storage::disk($disk)->put($path, (string) $image->encodeUsingFileExtension('webp', quality: 82));

        return $path;
    }
}
