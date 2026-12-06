<?php

declare(strict_types=1);

namespace App\Marketing\UI\Storefront;

use App\Catalog\Domain\BaseUnit;
use App\Marketing\Application\ProductFeed;
use App\Settings\Application\ShopSettingsProvider;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Product feeds for Google Merchant Center (XML) and idealo (CSV).
 * Set FEED_TOKEN to require ?token=… (recommended for idealo with purchase prices hidden).
 */
final readonly class FeedController
{
    public function __construct(
        private ProductFeed $feed,
        private ShopSettingsProvider $settings,
        private UrlGeneratorInterface $urls,
        #[Autowire('%env(default::FEED_TOKEN)%')]
        private ?string $token,
    ) {
    }

    #[Route(path: '/feeds/google-{locale}.xml', name: 'feed_google', requirements: ['locale' => '[a-z]{2}'], methods: ['GET'])]
    public function google(Request $request, string $locale): StreamedResponse
    {
        $this->guard($request, $locale);
        $settings = $this->settings->get();
        $e = static fn (?string $v): string => htmlspecialchars((string) $v, \ENT_XML1 | \ENT_QUOTES, 'UTF-8');

        $response = new StreamedResponse(function () use ($locale, $settings, $e): void {
            echo '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<rss version="2.0" xmlns:g="http://base.google.com/ns/1.0"><channel>';
            echo '<title>'.$e($settings->shopName).'</title><link>'.$e($this->home($locale)).'</link><description>'.$e($settings->shopName).'</description>'."\n";
            foreach ($this->feed->rows($locale) as $row) {
                echo '<item>';
                echo '<g:id>'.$e($row['id']).'</g:id><g:item_group_id>'.$e($row['groupId']).'</g:item_group_id>';
                echo '<title>'.$e($row['title']).'</title><description>'.$e($row['description']).'</description>';
                echo '<link>'.$e($row['link']).'</link>';
                if (null !== $row['image']) {
                    echo '<g:image_link>'.$e($row['image']).'</g:image_link>';
                }
                if (null !== $row['compareAt']) {
                    echo '<g:price>'.$e($row['compareAt']->toDecimal().' '.$row['compareAt']->currency()).'</g:price>';
                    echo '<g:sale_price>'.$e($row['price']->toDecimal().' '.$row['price']->currency()).'</g:sale_price>';
                } else {
                    echo '<g:price>'.$e($row['price']->toDecimal().' '.$row['price']->currency()).'</g:price>';
                }
                echo '<g:availability>'.($row['available'] ? 'in_stock' : 'out_of_stock').'</g:availability><g:condition>new</g:condition>';
                if (null !== $row['brand']) {
                    echo '<g:brand>'.$e($row['brand']).'</g:brand>';
                }
                echo null !== $row['gtin'] ? '<g:gtin>'.$e($row['gtin']).'</g:gtin>' : '<g:identifier_exists>no</g:identifier_exists><g:mpn>'.$e($row['id']).'</g:mpn>';
                if (null !== $row['basePrice']) {
                    $unit = BaseUnit::SquareMetre === $row['basePrice']->unit ? 'sqm' : $row['basePrice']->unit->value;
                    echo '<g:unit_pricing_measure>'.$e(rtrim(rtrim(number_format($row['basePrice']->contentMilli / 1000, 3, '.', ''), '0'), '.').' '.$unit).'</g:unit_pricing_measure>';
                    echo '<g:unit_pricing_base_measure>1 '.$e($unit).'</g:unit_pricing_base_measure>';
                }
                if (null !== $row['weightGrams'] && !$row['digital']) {
                    echo '<g:shipping_weight>'.$row['weightGrams'].' g</g:shipping_weight>';
                }
                echo "</item>\n";
            }
            echo '</channel></rss>';
        });
        $response->headers->set('Content-Type', 'application/xml; charset=UTF-8');

        return $this->cacheable($response);
    }

    #[Route(path: '/feeds/idealo.csv', name: 'feed_idealo', methods: ['GET'])]
    public function idealo(Request $request): StreamedResponse
    {
        $this->guard($request, 'de');
        $response = new StreamedResponse(function (): void {
            $out = fopen('php://output', 'w');
            \assert(false !== $out);
            fputcsv($out, ['sku', 'title', 'price', 'url', 'imageUrl', 'availability', 'deliveryTime', 'ean', 'brand', 'basePrice', 'description'], ';', '"', '');
            foreach ($this->feed->rows('de') as $row) {
                $delivery = $row['digital'] ? 'Download' : (null === $row['delivery'] ? '' : $row['delivery']['min'].'-'.$row['delivery']['max'].' Werktage');
                fputcsv($out, [
                    $row['id'],
                    $row['title'],
                    $row['price']->toDecimal(),
                    $row['link'],
                    $row['image'] ?? '',
                    $row['available'] ? 'lieferbar' : 'nicht lieferbar',
                    $row['available'] ? $delivery : '',
                    $row['gtin'] ?? '',
                    $row['brand'] ?? '',
                    null === $row['basePrice'] ? '' : $row['basePrice']->price->toDecimal().' EUR / 1 '.$row['basePrice']->unit->symbol(),
                    mb_substr($row['description'], 0, 1000),
                ], ';', '"', '');
            }
            fclose($out);
        });
        $response->headers->set('Content-Type', 'text/csv; charset=UTF-8');

        return $this->cacheable($response);
    }

    private function guard(Request $request, string $locale): void
    {
        if (null !== $this->token && '' !== $this->token && !hash_equals($this->token, $request->query->getString('token'))) {
            throw new AccessDeniedHttpException();
        }
        if (!\in_array($locale, $this->settings->get()->enabledLocales, true)) {
            throw new NotFoundHttpException();
        }
    }

    private function home(string $locale): string
    {
        return $this->urls->generate('home', ['_locale' => $locale], UrlGeneratorInterface::ABSOLUTE_URL);
    }

    private function cacheable(StreamedResponse $response): StreamedResponse
    {
        $response->headers->set('X-Robots-Tag', 'noindex');

        return $response->setPublic()->setMaxAge(0)->setSharedMaxAge(3600);
    }
}
