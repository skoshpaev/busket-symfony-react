<?php

namespace App\Entity;

use App\Repository\ProductRepository;
use DateTimeImmutable;
use JsonException;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ProductRepository::class)]
#[ORM\Table(name: 'basket_product')]
#[ORM\UniqueConstraint(name: 'uniq_basket_product_slug', columns: ['slug'])]
#[ORM\Index(name: 'idx_basket_product_public_order', columns: ['is_published', 'sort_order'])]
#[ORM\Index(name: 'idx_basket_product_featured', columns: ['is_published', 'is_featured'])]
#[UniqueEntity(fields: ['slug'], message: 'Такой адрес изделия уже используется.')]
#[Assert\Callback('validateConfigurationOptionsJson')]
class Product
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Category::class)]
    #[ORM\JoinColumn(name: 'category_id', nullable: false, onDelete: 'RESTRICT')]
    #[Assert\NotNull(message: 'Выберите категорию.')]
    private Category $category;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank(message: 'Укажите название изделия.')]
    #[Assert\Length(max: 180)]
    private string $name;

    #[ORM\Column(length: 200)]
    #[Assert\NotBlank(message: 'Укажите адрес изделия.')]
    #[Assert\Regex(pattern: '/^[a-z0-9]+(?:-[a-z0-9]+)*$/', message: 'Используйте латинские строчные буквы, цифры и дефисы.')]
    #[Assert\Length(max: 200)]
    private string $slug;

    #[ORM\Column(name: 'short_description', length: 500, nullable: true)]
    private ?string $shortDescription = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    #[ORM\Column(name: 'configuration_options', type: 'json')]
    private array $configurationOptions = [];

    private ?string $configurationOptionsJson = null;

    #[ORM\Column(name: 'sort_order')]
    private int $sortOrder = 0;

    #[ORM\Column(name: 'is_published')]
    private bool $isPublished = false;

    #[ORM\Column(name: 'is_featured')]
    private bool $isFeatured = false;

    #[ORM\Column(name: 'price_from', type: 'decimal', precision: 10, scale: 2, nullable: true)]
    #[Assert\Regex(pattern: '/^\d+(?:\.\d{1,2})?$/', message: 'Введите цену числом с точкой и не более чем двумя знаками после неё.', match: true)]
    private ?string $priceFrom = null;

    #[ORM\Column(length: 3, nullable: true)]
    private ?string $currency = null;

    #[ORM\Column(name: 'availability_status', length: 32, nullable: true)]
    private ?string $availabilityStatus = null;

    #[ORM\Column(name: 'seo_title', length: 180, nullable: true)]
    private ?string $seoTitle = null;

    #[ORM\Column(name: 'seo_description', length: 320, nullable: true)]
    private ?string $seoDescription = null;

    #[ORM\OneToMany(mappedBy: 'product', targetEntity: ProductPhoto::class, cascade: ['persist'], orphanRemoval: false)]
    #[ORM\OrderBy(['position' => 'ASC', 'id' => 'ASC'])]
    private Collection $photos;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'updated_at', type: 'datetime_immutable')]
    private DateTimeImmutable $updatedAt;

    public function __construct(Category $category, string $name, string $slug)
    {
        $this->category = $category;
        $this->name = $name;
        $this->slug = $slug;
        $this->photos = new ArrayCollection();
        $this->createdAt = new DateTimeImmutable();
        $this->updatedAt = $this->createdAt;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCategory(): Category
    {
        return $this->category;
    }

    public function setCategory(Category $category): self
    {
        $this->category = $category;
        $this->touch();

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function __toString(): string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;
        $this->touch();

        return $this;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): self
    {
        $this->slug = $slug;
        $this->touch();

        return $this;
    }

    public function getShortDescription(): ?string
    {
        return $this->shortDescription;
    }

    public function setShortDescription(?string $shortDescription): self
    {
        $this->shortDescription = $shortDescription;
        $this->touch();

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;
        $this->touch();

        return $this;
    }

    public function getConfigurationOptions(): array
    {
        return $this->configurationOptions;
    }

    public function setConfigurationOptions(array $configurationOptions): self
    {
        $this->configurationOptions = $configurationOptions;
        $this->configurationOptionsJson = null;
        $this->touch();

        return $this;
    }

    public function getConfigurationOptionsJson(): string
    {
        if ($this->configurationOptionsJson !== null) {
            return $this->configurationOptionsJson;
        }

        return json_encode($this->configurationOptions, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '[]';
    }

    public function setConfigurationOptionsJson(string $configurationOptionsJson): self
    {
        $this->configurationOptionsJson = $configurationOptionsJson;

        try {
            $decoded = json_decode($configurationOptionsJson, true, 512, JSON_THROW_ON_ERROR);
            if (is_array($decoded)) {
                $this->configurationOptions = $decoded;
            }
        } catch (JsonException) {
        }

        $this->touch();

        return $this;
    }

    public function validateConfigurationOptionsJson(ExecutionContextInterface $context): void
    {
        if ($this->configurationOptionsJson === null) {
            return;
        }

        try {
            $decoded = json_decode($this->configurationOptionsJson, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $context->buildViolation('Введите корректный JSON-массив вариантов.')
                ->atPath('configurationOptionsJson')
                ->addViolation();

            return;
        }

        if (!is_array($decoded)) {
            $context->buildViolation('Варианты должны быть JSON-массивом или объектом.')
                ->atPath('configurationOptionsJson')
                ->addViolation();
        }
    }

    public function getSortOrder(): int
    {
        return $this->sortOrder;
    }

    public function setSortOrder(int $sortOrder): self
    {
        $this->sortOrder = $sortOrder;
        $this->touch();

        return $this;
    }

    public function isPublished(): bool
    {
        return $this->isPublished;
    }

    public function setPublished(bool $isPublished): self
    {
        $this->isPublished = $isPublished;
        $this->touch();

        return $this;
    }

    public function isFeatured(): bool
    {
        return $this->isFeatured;
    }

    public function setFeatured(bool $isFeatured): self
    {
        $this->isFeatured = $isFeatured;
        $this->touch();

        return $this;
    }

    public function getPriceFrom(): ?string
    {
        return $this->priceFrom;
    }

    public function setPriceFrom(?string $priceFrom): self
    {
        $this->priceFrom = $priceFrom;
        $this->touch();

        return $this;
    }

    public function getCurrency(): ?string
    {
        return $this->currency;
    }

    public function setCurrency(?string $currency): self
    {
        $this->currency = $currency;
        $this->touch();

        return $this;
    }

    public function getAvailabilityStatus(): ?string
    {
        return $this->availabilityStatus;
    }

    public function setAvailabilityStatus(?string $availabilityStatus): self
    {
        $this->availabilityStatus = $availabilityStatus;
        $this->touch();

        return $this;
    }

    public function getSeoTitle(): ?string
    {
        return $this->seoTitle;
    }

    public function setSeoTitle(?string $seoTitle): self
    {
        $this->seoTitle = $seoTitle;
        $this->touch();

        return $this;
    }

    public function getSeoDescription(): ?string
    {
        return $this->seoDescription;
    }

    public function setSeoDescription(?string $seoDescription): self
    {
        $this->seoDescription = $seoDescription;
        $this->touch();

        return $this;
    }

    public function getPhotos(): Collection
    {
        return $this->photos;
    }

    public function addPhoto(ProductPhoto $photo): self
    {
        if (!$this->photos->contains($photo)) {
            $this->photos->add($photo);
            $photo->setProduct($this);
        }

        return $this;
    }

    public function removePhoto(ProductPhoto $photo): self
    {
        $this->photos->removeElement($photo);

        return $this;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): DateTimeImmutable
    {
        return $this->updatedAt;
    }

    private function touch(): void
    {
        $this->updatedAt = new DateTimeImmutable();
    }
}
