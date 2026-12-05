<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Catalog\Domain\ProductVariant;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;

final class ProductBuyBoxTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testSelectingOptionsSwitchesVariantPriceAndStock(): void
    {
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $xxl = $em->getRepository(ProductVariant::class)->findOneBy(['sku' => 'TS-BASIC-NAVY-XXL']);
        self::assertNotNull($xxl);
        $product = $xxl->getProduct();

        $component = $this->createLiveComponent('Catalog:ProductBuyBox', ['product' => $product]);
        $html = (string) $component->render();
        self::assertStringContainsString('TS-BASIC-BLACK-XS', $html, 'first available variant is preselected');
        self::assertStringContainsString('19,90', $html);

        $selection = [];
        foreach ($xxl->getOptionValues() as $value) {
            $selection[$value->getProperty()->getId()->toRfc4122()] = $value->getId()->toRfc4122();
        }
        $component->set('selection', $selection);
        $html = (string) $component->render();

        self::assertStringContainsString('TS-BASIC-NAVY-XXL', $html);
        self::assertStringContainsString('21,90', $html, 'XXL costs 2 € more');
        self::assertStringContainsString('Sofort lieferbar', $html);
    }

    public function testSoldOutVariantIsMarked(): void
    {
        $em = self::getContainer()->get(EntityManagerInterface::class);
        // In the demo data, XS of the second colour is sold out.
        $soldOut = $em->getRepository(ProductVariant::class)->findOneBy(['sku' => 'TS-BASIC-WHITE-XS']);
        self::assertNotNull($soldOut);

        $component = $this->createLiveComponent('Catalog:ProductBuyBox', ['product' => $soldOut->getProduct(), 'variantId' => $soldOut->getId()->toRfc4122()]);
        $html = (string) $component->render();

        self::assertStringContainsString('TS-BASIC-WHITE-XS', $html);
        self::assertStringContainsString('Derzeit nicht verfügbar', $html);
    }
}
