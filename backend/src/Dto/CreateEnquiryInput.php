<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

final class CreateEnquiryInput
{
    public function __construct(
        #[Assert\NotBlank(message: 'Enter your name.')]
        #[Assert\Length(max: 120, maxMessage: 'Name must be 120 characters or fewer.')]
        public string $name,

        #[Assert\Choice(choices: ['email', 'phone', 'whatsapp'], message: 'Choose email, phone or WhatsApp.')]
        public string $preferredContactMethod,

        #[Assert\Length(max: 40, maxMessage: 'Phone number must be 40 characters or fewer.')]
        #[Assert\Regex(pattern: '/^\\+?[0-9][0-9\\s().-]{5,38}$/', message: 'Enter a valid phone number.')]
        public ?string $phone,

        #[Assert\Length(max: 254, maxMessage: 'Email address must be 254 characters or fewer.')]
        #[Assert\Email(message: 'Enter a valid email address.')]
        public ?string $email,

        #[Assert\NotBlank(message: 'Enter a message.')]
        #[Assert\Length(max: 4000, maxMessage: 'Message must be 4,000 characters or fewer.')]
        public string $message,

        #[Assert\Length(max: 200, maxMessage: 'Product address is too long.')]
        #[Assert\Regex(pattern: '/^[a-z0-9]+(?:-[a-z0-9]+)*$/', message: 'Product address is invalid.')]
        public ?string $productSlug,

        #[Assert\Length(max: 255, maxMessage: 'Invalid form value.')]
        public string $website,
    ) {
    }

    #[Assert\Callback]
    public function validatePreferredContact(ExecutionContextInterface $context): void
    {
        if (in_array($this->preferredContactMethod, ['phone', 'whatsapp'], true) && $this->phone === null) {
            $context->buildViolation('Enter a phone number for the selected contact method.')
                ->atPath('phone')
                ->addViolation();
        }

        if ($this->preferredContactMethod === 'email' && $this->email === null) {
            $context->buildViolation('Enter an email address for the selected contact method.')
                ->atPath('email')
                ->addViolation();
        }
    }
}
