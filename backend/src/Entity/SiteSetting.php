<?php

namespace App\Entity;

use App\Repository\SiteSettingRepository;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use JsonException;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: SiteSettingRepository::class)]
#[ORM\Table(name: 'site_setting')]
#[ORM\UniqueConstraint(name: 'uniq_site_setting_key', columns: ['setting_key'])]
#[UniqueEntity(fields: ['key'], message: 'Эта настройка уже создана.')]
#[Assert\Callback('validateValueText')]
class SiteSetting
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(name: 'setting_key', length: 100)]
    #[Assert\NotBlank(message: 'Выберите настройку.')]
    private string $key;

    #[ORM\Column(name: 'setting_value', type: 'json')]
    private mixed $value;

    private ?string $valueText = null;

    #[ORM\Column(name: 'is_public')]
    private bool $isPublic = false;

    #[ORM\Column(name: 'updated_at', type: 'datetime_immutable')]
    private DateTimeImmutable $updatedAt;

    public function __construct(string $key, mixed $value, bool $isPublic = false)
    {
        $this->key = $key;
        $this->value = $value;
        $this->isPublic = $isPublic;
        $this->updatedAt = new DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getKey(): string
    {
        return $this->key;
    }

    public function setKey(string $key): self
    {
        $this->key = $key;
        $this->touch();

        return $this;
    }

    public function getValue(): mixed
    {
        return $this->value;
    }

    public function setValue(mixed $value): self
    {
        $this->value = $value;
        $this->valueText = null;
        $this->touch();

        return $this;
    }

    public function getValueText(): string
    {
        if ($this->valueText !== null) {
            return $this->valueText;
        }

        if (is_string($this->value)) {
            return $this->value;
        }

        if ($this->value === null) {
            return '';
        }

        return json_encode($this->value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '';
    }

    public function setValueText(string $valueText): self
    {
        $this->valueText = $valueText;
        $text = trim($valueText);

        if ($text !== '' && ($text[0] === '[' || $text[0] === '{')) {
            try {
                $decoded = json_decode($text, true, 512, JSON_THROW_ON_ERROR);
                if (is_array($decoded)) {
                    $this->value = $decoded;
                }
            } catch (JsonException) {
            }
        } else {
            $this->value = $valueText;
        }

        $this->touch();

        return $this;
    }

    public function validateValueText(ExecutionContextInterface $context): void
    {
        if ($this->valueText === null) {
            return;
        }

        $text = trim($this->valueText);
        if ($text === '' || ($text[0] !== '[' && $text[0] !== '{')) {
            return;
        }

        try {
            $decoded = json_decode($text, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $context->buildViolation('Проверьте синтаксис JSON-массива.')
                ->atPath('valueText')
                ->addViolation();

            return;
        }

        if (!is_array($decoded)) {
            $context->buildViolation('Значение должно быть текстом или JSON-массивом.')
                ->atPath('valueText')
                ->addViolation();
        }
    }

    public function isPublic(): bool
    {
        return $this->isPublic;
    }

    public function setPublic(bool $isPublic): self
    {
        $this->isPublic = $isPublic;
        $this->touch();

        return $this;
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
