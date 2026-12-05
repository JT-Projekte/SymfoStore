<?php

declare(strict_types=1);

namespace App\Customer\Application\Validator;

use App\Customer\Domain\Customer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

final class UniqueCustomerEmailValidator extends ConstraintValidator
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof UniqueCustomerEmail) {
            throw new UnexpectedTypeException($constraint, UniqueCustomerEmail::class);
        }
        if (!\is_string($value) || '' === $value) {
            return;
        }

        $filters = $this->em->getFilters();
        $wasEnabled = $filters->isEnabled('soft_delete');
        if ($wasEnabled) {
            $filters->disable('soft_delete');
        }
        try {
            $exists = null !== $this->em->getRepository(Customer::class)->findOneBy(['email' => Customer::normalizeEmail($value)]);
        } finally {
            if ($wasEnabled) {
                $filters->enable('soft_delete');
            }
        }

        if ($exists) {
            $this->context->buildViolation($constraint->message)->addViolation();
        }
    }
}
