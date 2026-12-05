<?php

declare(strict_types=1);

namespace App\Tests\Unit\Catalog;

use App\Catalog\Application\Query\ProductListingQuery;
use App\Catalog\Domain\Category;
use App\Catalog\Domain\CategoryTranslation;
use App\Catalog\Domain\Product;
use App\Catalog\Domain\ProductTranslation;
use App\Catalog\Domain\ProductType;
use App\Catalog\Domain\ProductVariant;
use App\Catalog\Domain\Property;
use App\Catalog\Domain\PropertyValue;
use App\Catalog\Domain\PropertyValueTranslation;
use App\Pricing\Domain\TaxClass;
use PHPUnit\Framework\TestCase;

final class CatalogDomainTest extends TestCase
{
    public function testCategoryTreeRejectsCycles(): void
    {
        $root = new Category();
        $child = new Category();
        $child->setParent($root);

        self::assertSame([$root, $child], $child->getPath());
        self::assertSame(1, $child->getDepth());

        $this->expectException(\InvalidArgumentException::class);
        $root->setParent($child);
    }

    public function testTranslationFallback(): void
    {
        $category = new Category();
        $category->addTranslation(new CategoryTranslation('de', 'Hosen', 'hosen'));

        self::assertSame('Hosen', $category->getName('en'), 'falls back to German');
        $category->addTranslation(new CategoryTranslation('en', 'Trousers', 'trousers'));
        self::assertSame('Trousers', $category->getName('en'));
        self::assertCount(2, $category->getTranslations());

        // Replacing a translation for the same locale keeps one entry.
        $category->addTranslation(new CategoryTranslation('en', 'Pants', 'pants'));
        self::assertCount(2, $category->getTranslations());
        self::assertSame('Pants', $category->getName('en'));
    }

    public function testVariantOptionKeyAndLabels(): void
    {
        $product = new Product(ProductType::Physical, new TaxClass('standard', 'Standard'));
        $product->addTranslation(new ProductTranslation('de', 'Shirt', 'shirt'));
        $size = new Property('size');
        $m = new PropertyValue($size);
        $m->addTranslation(new PropertyValueTranslation('de', 'M'));

        $variant = new ProductVariant($product, 'SHIRT-M');
        $variant->addOptionValue($m);
        $product->addVariant($variant);

        self::assertSame([$m->getId()->toRfc4122()], $variant->optionKey());
        self::assertSame('Shirt – M', $variant->getName());
        self::assertTrue($product->hasVariantOptions());
        self::assertTrue($product->isPurchasable());

        $product->softDelete(new \DateTimeImmutable());
        self::assertFalse($product->isPurchasable());
    }

    public function testMainCategoryIsAlsoAssigned(): void
    {
        $product = new Product(ProductType::Digital, new TaxClass('standard', 'Standard'));
        $category = new Category();
        $product->setMainCategory($category);

        self::assertTrue($product->getCategories()->contains($category));
        self::assertFalse($product->getType()->requiresShipping());
    }

    public function testBooleanModeSearchTermIsSanitised(): void
    {
        self::assertSame('+blue* +shirt*', ProductListingQuery::booleanModeTerm('Blue "shirt"*'));
        self::assertSame('', ProductListingQuery::booleanModeTerm('+- @ x'));
        self::assertSame('+größe*', ProductListingQuery::booleanModeTerm('Größe'));
    }
}
