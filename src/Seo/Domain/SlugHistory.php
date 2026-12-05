<?php

declare(strict_types=1);

namespace App\Seo\Domain;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * Former slug of a product or category. Requests to old URLs are answered with a 301 to the
 * current canonical URL, so changing a slug never breaks links or rankings.
 */
#[ORM\Entity(readOnly: true)]
#[ORM\Table(name: 'seo_slug_history')]
#[ORM\UniqueConstraint(name: 'uniq_slug_history', columns: ['type', 'locale', 'slug'])]
class SlugHistory
{
    public const string PRODUCT = 'product';
    public const string CATEGORY = 'category';

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    public function __construct(
        #[ORM\Column(length: 20)]
        private string $type,
        #[ORM\Column(length: 5)]
        private string $locale,
        #[ORM\Column(length: 220)]
        private string $slug,
        #[ORM\Column(type: 'uuid')]
        private Uuid $entityId,
        #[ORM\Column(type: 'datetime_immutable')]
        private \DateTimeImmutable $changedAt,
    ) {
        $this->id = Uuid::v7();
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getLocale(): string
    {
        return $this->locale;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function getEntityId(): Uuid
    {
        return $this->entityId;
    }

    public function getChangedAt(): \DateTimeImmutable
    {
        return $this->changedAt;
    }
}
