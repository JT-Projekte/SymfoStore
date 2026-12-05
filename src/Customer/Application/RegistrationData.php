<?php

declare(strict_types=1);

namespace App\Customer\Application;

use App\Customer\Application\Validator\UniqueCustomerEmail;
use Symfony\Component\Validator\Constraints as Assert;

final class RegistrationData
{
    #[Assert\Choice(choices: ['mrs', 'mr', 'diverse'])]
    public ?string $salutation = null;

    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    public string $firstName = '';

    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    public string $lastName = '';

    #[Assert\NotBlank]
    #[Assert\Email]
    #[Assert\Length(max: 180)]
    #[UniqueCustomerEmail]
    public string $email = '';

    #[Assert\NotBlank]
    #[Assert\Length(min: 10, max: 4096)]
    #[Assert\NotCompromisedPassword(skipOnError: true)]
    public string $plainPassword = '';

    #[Assert\IsTrue(message: 'customer.register.privacy_required')]
    public bool $acceptPrivacy = false;
}
