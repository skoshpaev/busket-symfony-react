<?php

namespace App\Entity;

use App\Enum\EnquiryStatus;
use App\Repository\EnquiryRepository;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: EnquiryRepository::class)]
#[ORM\Table(name: 'order_enquiry')]
#[ORM\Index(name: 'idx_order_enquiry_status_date', columns: ['status', 'created_at'])]
#[ORM\Index(name: 'idx_order_enquiry_product', columns: ['product_id'])]
class Enquiry
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Product::class)]
    #[ORM\JoinColumn(name: 'product_id', nullable: true, onDelete: 'SET NULL')]
    private ?Product $product = null;

    #[ORM\ManyToOne(targetEntity: Customer::class)]
    #[ORM\JoinColumn(name: 'customer_id', nullable: true, onDelete: 'SET NULL')]
    private ?Customer $customer = null;

    #[ORM\Column(length: 120)]
    private string $name;

    #[ORM\Column(name: 'preferred_contact_method', length: 20)]
    private string $preferredContactMethod;

    #[ORM\Column(length: 40, nullable: true)]
    private ?string $phone = null;

    #[ORM\Column(length: 254, nullable: true)]
    private ?string $email = null;

    #[ORM\Column(type: 'text')]
    private string $message;

    #[ORM\Column(name: 'product_name_snapshot', length: 180, nullable: true)]
    private ?string $productNameSnapshot = null;

    #[ORM\Column(name: 'product_slug_snapshot', length: 200, nullable: true)]
    private ?string $productSlugSnapshot = null;

    #[ORM\Column(name: 'requested_options', type: 'json')]
    private array $requestedOptions = [];

    #[ORM\Column(length: 32, enumType: EnquiryStatus::class)]
    private EnquiryStatus $status = EnquiryStatus::New;

    #[ORM\Column(name: 'internal_notes', type: 'text', nullable: true)]
    private ?string $internalNotes = null;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'updated_at', type: 'datetime_immutable')]
    private DateTimeImmutable $updatedAt;

    public function __construct(
        string $name,
        string $preferredContactMethod,
        string $message,
        ?string $phone,
        ?string $email,
        array $requestedOptions,
        ?Product $product = null,
    ) {
        $this->name = $name;
        $this->preferredContactMethod = $preferredContactMethod;
        $this->message = $message;
        $this->phone = $phone;
        $this->email = $email;
        $this->requestedOptions = $requestedOptions;
        $this->setProduct($product);
        $this->createdAt = new DateTimeImmutable();
        $this->updatedAt = $this->createdAt;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProduct(): ?Product
    {
        return $this->product;
    }

    public function setProduct(?Product $product): self
    {
        $this->product = $product;
        $this->productNameSnapshot = $product?->getName();
        $this->productSlugSnapshot = $product?->getSlug();
        $this->touch();

        return $this;
    }

    public function getCustomer(): ?Customer
    {
        return $this->customer;
    }

    public function setCustomer(?Customer $customer): self
    {
        $this->customer = $customer;
        $this->touch();

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getPreferredContactMethod(): string
    {
        return $this->preferredContactMethod;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    public function getProductNameSnapshot(): ?string
    {
        return $this->productNameSnapshot;
    }

    public function getProductSlugSnapshot(): ?string
    {
        return $this->productSlugSnapshot;
    }

    public function getRequestedOptions(): array
    {
        return $this->requestedOptions;
    }

    public function getStatus(): EnquiryStatus
    {
        return $this->status;
    }

    public function setStatus(EnquiryStatus $status): self
    {
        $this->status = $status;
        $this->touch();

        return $this;
    }

    public function getInternalNotes(): ?string
    {
        return $this->internalNotes;
    }

    public function setInternalNotes(?string $internalNotes): self
    {
        $this->internalNotes = $internalNotes;
        $this->touch();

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
