<?php

namespace App\Tests\Admin;

use App\Entity\Category;
use App\Entity\Product;
use App\Entity\ProductPhoto;
use App\Service\BasketPhotoStorage;
use PHPUnit\Framework\TestCase;

final class BasketPhotoStorageTest extends TestCase
{
    private string $uploadDirectory;
    private string $outsideFile;

    protected function setUp(): void
    {
        $this->uploadDirectory = sys_get_temp_dir().'/basket-photo-storage-'.bin2hex(random_bytes(8));
        mkdir($this->uploadDirectory);
        $this->outsideFile = $this->uploadDirectory.'-outside.txt';
        file_put_contents($this->outsideFile, 'preserve');
        file_put_contents(
            $this->uploadDirectory.'/basket.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/m3cAAAAASUVORK5CYII=', true),
        );
    }

    protected function tearDown(): void
    {
        foreach (glob($this->uploadDirectory.'/*') ?: [] as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        if (is_dir($this->uploadDirectory)) {
            rmdir($this->uploadDirectory);
        }
        if (is_file($this->outsideFile)) {
            unlink($this->outsideFile);
        }
    }

    public function testMetadataUsesTheActualImageAndDeletionCannotEscapeTheUploadDirectory(): void
    {
        $category = new Category('Test category', 'test-category');
        $product = new Product($category, 'Test basket', 'test-basket');
        $photo = new ProductPhoto($product, 'basket.png', 'Test image', 'application/octet-stream', 0);
        $storage = new BasketPhotoStorage($this->uploadDirectory);

        $storage->refreshMetadata($photo);

        self::assertSame('image/png', $photo->getMimeType());
        self::assertGreaterThan(0, (int) $photo->getSizeBytes());
        self::assertSame(1, $photo->getWidth());
        self::assertSame(1, $photo->getHeight());

        $storage->remove('../'.basename($this->outsideFile));
        self::assertFileExists($this->outsideFile);

        $storage->remove($photo->getStoragePath());
        self::assertFileDoesNotExist($this->uploadDirectory.'/basket.png');
    }
}
