<?php

namespace App\Domains\Administration\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class PublicImageStorageService
{
    public function store(?UploadedFile $image, string $directory): ?string
    {
        return $image?->storePublicly($directory, 'public');
    }

    public function delete(?string $path): void
    {
        if ($path !== null) {
            Storage::disk('public')->delete($path);
        }
    }
}
