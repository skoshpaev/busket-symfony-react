<?php

namespace App\Service;

use App\Entity\ProductPhoto;
use finfo;
use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final class BasketPhotoStorage
{
    public function __construct(
        #[Autowire('%env(resolve:UPLOAD_DIR)%')]
        private readonly string $uploadDirectory,
    ) {
    }

    public function refreshMetadata(ProductPhoto $photo): void
    {
        $path = $this->resolveExistingFile($photo->getStoragePath());
        if ($path === null) {
            throw new RuntimeException('Загруженный файл фотографии не найден в постоянном хранилище.');
        }

        $image = @getimagesize($path);
        $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($path);
        $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/webp'];
        if (!is_array($image) || !is_string($mimeType) || !in_array($mimeType, $allowedMimeTypes, true)) {
            throw new RuntimeException('Файл не является изображением JPEG, PNG или WebP.');
        }

        $size = filesize($path);
        if ($size === false) {
            throw new RuntimeException('Не удалось определить размер фотографии.');
        }

        $photo
            ->setMimeType($mimeType)
            ->setSizeBytes($size)
            ->setWidth($image[0])
            ->setHeight($image[1]);
    }

    public function remove(string $storedPath): void
    {
        $path = $this->resolveExistingFile($storedPath);
        if ($path !== null) {
            unlink($path);
        }
    }

    private function resolveExistingFile(string $storedPath): ?string
    {
        $relativePath = ltrim($storedPath, '/');
        if ($relativePath === '' || str_contains($relativePath, "\\")) {
            return null;
        }

        foreach (explode('/', $relativePath) as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..' || !preg_match('/^[A-Za-z0-9._-]+$/', $segment)) {
                return null;
            }
        }

        $root = realpath($this->uploadDirectory);
        if ($root === false) {
            return null;
        }

        $path = realpath($root.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relativePath));
        if ($path === false || !is_file($path) || !str_starts_with($path, $root.DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $path;
    }
}
