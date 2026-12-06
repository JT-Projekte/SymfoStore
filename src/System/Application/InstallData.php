<?php

declare(strict_types=1);

namespace App\System\Application;

use Symfony\Component\Validator\Constraints as Assert;

final class InstallData
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 120)]
    public string $shopName = '';

    #[Assert\NotBlank]
    #[Assert\Length(max: 160)]
    public string $companyName = '';

    #[Assert\NotBlank]
    #[Assert\Email]
    public string $contactEmail = '';

    #[Assert\NotBlank]
    #[Assert\Length(max: 120)]
    public string $adminName = '';

    #[Assert\NotBlank]
    #[Assert\Email]
    public string $adminEmail = '';

    #[Assert\NotBlank]
    #[Assert\Length(min: 12, max: 4096)]
    #[Assert\NotCompromisedPassword(skipOnError: true)]
    public string $adminPassword = '';

    public bool $smallBusiness = false;

    public bool $demoData = false;
}
