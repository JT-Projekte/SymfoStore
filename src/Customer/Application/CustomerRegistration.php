<?php

declare(strict_types=1);

namespace App\Customer\Application;

use App\Customer\Domain\Customer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Registers a customer. The account stays locked until the e-mail address is confirmed
 * (double opt-in); the confirmation mail is sent by SendVerificationMailListener.
 */
final readonly class CustomerRegistration
{
    public function __construct(
        private EntityManagerInterface $em,
        private UserPasswordHasherInterface $hasher,
    ) {
    }

    public function register(RegistrationData $data, string $locale): Customer
    {
        $customer = Customer::register($data->email, $data->firstName, $data->lastName, '', $locale);
        $customer->setSalutation($data->salutation);
        $customer->setPassword($this->hasher->hashPassword($customer, $data->plainPassword));

        $this->em->persist($customer);
        $this->em->flush();

        return $customer;
    }
}
