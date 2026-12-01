<?php

namespace App\Entity;

use App\Repository\ProductPhotoRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ProductPhotoRepository::class)]
#[ORM\Table(name: 'basket_product_photo')]
#[ORM\UniqueConstraint(name: 'uniq_basket_product_photo_path', columns: ['storage_path'])]
#[ORM\Index(name: 'idx_basket_product_photo_order', columns: ['product_id', 'position'])]
class ProductPhoto
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Product::class, inversedBy: 'photos')]
    #[ORM\JoinColumn(name: 'product_id', nullable: false, onDelete: 'CASCADE')]
    private Product $product;

    #[ORM\Column(name: 'storage_path', length: 512)]
    #[Assert\NotBlank(message: 'Загрузите фотографию.')]
    private string $storagePath;

    #[ORM\Column(name: 'alt_text', length: 255)]
    #[Assert\NotBlank(message: 'Добавьте описание фотографии для экранных дикторов.')]
    #[Assert\Length(max: 255)]
    private string $altText;

    #[ORM\Column(name: 'mime_type', length: 100)]
    private string $mimeType;

    #[ORM\Column(name: 'size_bytes', type: 'bigint')]
    private string $sizeBytes;

    #[ORM\Column]
    private int $position = 0;

    #[ORM\Column(name: 'is_primary')]
    private bool $isPrimary = false;

    #[ORM\Column(nullable: true)]
    private ?int $width = null;

    #[ORM\Column(nullable: true)]
    private ?int $height = null;

    public function __construct(Product $product, string $storagePath, string $altText, string $mimeType, int $sizeBytes)
    {
        $this->product = $product;
        $this->storagePath = $storagePath;
        $this->altText = $altText;
        $this->mimeType = $mimeType;
        $this->sizeBytes = (string) $sizeBytes;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProduct(): Product
    {
        return $this->product;
    }

    public function setProduct(Product $product): self
    {
        $this->product = $product;

        return $this;
    }

    public function getStoragePath(): string
    {
        return $this->storagePath;
    }

    public function setStoragePath(string $storagePath): self
    {
        $this->storagePath = $storagePath;

        return $this;
    }

    public function getAltText(): string
    {
        return $this->altText;
    }

    public function setAltText(string $altText): self
    {
        $this->altText = $altText;

        return $this;
    }

    public function getMimeType(): string
    {
        return $this->mimeType;
    }

    public function setMimeType(string $mimeType): self
    {
        $this->mimeType = $mimeType;

        return $this;
    }

    public function getSizeBytes(): string
    {
        return $this->sizeBytes;
    }

    public function setSizeBytes(int|string $sizeBytes): self
    {
        $this->sizeBytes = (string) $sizeBytes;

        return $this;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): self
    {
        $this->position = $position;

        return $this;
    }

    public function isPrimary(): bool
    {
        return $this->isPrimary;
    }

    public function setPrimary(bool $isPrimary): self
    {
        $this->isPrimary = $isPrimary;

        return $this;
    }

    public function getWidth(): ?int
    {
        return $this->width;
    }

    public function setWidth(?int $width): self
    {
        $this->width = $width;

        return $this;
    }

    public function getHeight(): ?int
    {
        return $this->height;
    }

    public function setHeight(?int $height): self
    {
        $this->height = $height;

        return $this;
    }
}
