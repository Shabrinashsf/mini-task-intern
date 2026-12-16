<?php

namespace App\Domain\Catalog\Services;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ProductImageStorage
{
    private const DIRECTORY = 'products';

    public function store(UploadedFile $file): string
    {
        return $file->store(self::DIRECTORY, $this->diskName());
    }

    public function delete(?string $path): void
    {
        if ($path) {
            $this->disk()->delete($path);
        }
    }

    public function url(?string $path): ?string
    {
        return $path ? $this->disk()->url($path) : null;
    }

    private function disk(): Filesystem
    {
        return Storage::disk($this->diskName());
    }

    private function diskName(): string
    {
        return config('filesystems.default') === 'local' ? 'public' : config('filesystems.default');
    }
}
