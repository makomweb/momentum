<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class LegalInformation
{
    public function __construct(
        #[Autowire('%legal.organization_name%')]
        public string $organizationName,
        #[Autowire('%legal.address%')]
        public string $address,
        #[Autowire('%legal.city%')]
        public string $city,
        #[Autowire('%legal.postal_code%')]
        public string $postalCode,
        #[Autowire('%legal.country%')]
        public string $country,
        #[Autowire('%legal.contact_email%')]
        public string $email,
        #[Autowire('%legal.contact_phone%')]
        public string $phone,
        #[Autowire('%legal.data_protection_officer%')]
        public ?string $dataProtectionOfficer,
    ) {
    }

    public function isConfigured(): bool
    {
        return !empty($this->organizationName) && !empty($this->email);
    }

    public function getFullAddress(): string
    {
        $parts = array_filter([
            $this->address,
            $this->postalCode,
            $this->city,
            $this->country,
        ]);

        return implode("\n", $parts);
    }
}
