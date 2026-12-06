<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure\Doctrine;

use App\Catalog\Domain\Category;
use App\Catalog\Domain\Product;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;

/**
 * Storefront lookups by slug (entity read side of the Catalog module).
 */
final readonly class CatalogRepository
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function findActiveCategoryBySlug(string $slug, string $locale): ?Category
    {
        return $this->em->createQueryBuilder()
            ->select('c', 't')
            ->from(Category::class, 'c')
            ->join('c.translations', 'st')
            ->leftJoin('c.translations', 't')
            ->where('st.slug = :slug')
            ->andWhere('st.locale IN (:locales)')
            ->andWhere('c.active = true')
            ->setParameter('slug', $slug)
            ->setParameter('locales', array_unique([$locale, 'de']))
            ->orderBy('st.locale', 'de' === $locale ? 'ASC' : 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findActiveProductBySlug(string $slug, string $locale): ?Product
    {
        $id = $this->em->createQueryBuilder()
            ->select('p.id')
            ->from(Product::class, 'p')
            ->join('p.translations', 'st')
            ->where('st.slug = :slug')
            ->andWhere('st.locale IN (:locales)')
            ->andWhere('p.active = true')
            ->setParameter('slug', $slug)
            ->setParameter('locales', array_unique([$locale, 'de']))
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        if (null === $id) {
            return null;
        }

        // Fetch-join everything the product page needs in one go.
        return $this->em->createQueryBuilder()
            ->select('p', 't', 'v', 'ov', 'ovt', 'ovp', 'ovpt', 'pm', 'm', 'mf', 'pv', 'pvt', 'pvp', 'pvpt')
            ->from(Product::class, 'p')
            ->leftJoin('p.translations', 't')
            ->leftJoin('p.variants', 'v')
            ->leftJoin('v.optionValues', 'ov')
            ->leftJoin('ov.translations', 'ovt')
            ->leftJoin('ov.property', 'ovp')
            ->leftJoin('ovp.translations', 'ovpt')
            ->leftJoin('p.media', 'pm')
            ->leftJoin('pm.media', 'm')
            ->leftJoin('p.manufacturer', 'mf')
            ->leftJoin('p.propertyValues', 'pv')
            ->leftJoin('pv.translations', 'pvt')
            ->leftJoin('pv.property', 'pvp')
            ->leftJoin('pvp.translations', 'pvpt')
            ->where('p.id = :id')
            ->setParameter('id', $id['id'], 'uuid')
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findActiveProduct(Uuid $id): ?Product
    {
        $product = $this->em->find(Product::class, $id);

        return $product instanceof Product && $product->isActive() && !$product->isDeleted() ? $product : null;
    }

    public function findActiveCategory(Uuid $id): ?Category
    {
        $category = $this->em->find(Category::class, $id);

        return $category instanceof Category && $category->isActive() ? $category : null;
    }
}
