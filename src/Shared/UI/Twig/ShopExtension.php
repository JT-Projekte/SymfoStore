<?php

declare(strict_types=1);

namespace App\Shared\UI\Twig;

use App\Settings\Application\ShopSettingsProvider;
use App\Settings\Domain\ShopSettings;
use App\Shared\Domain\Money;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Attribute\AsTwigFilter;
use Twig\Attribute\AsTwigFunction;

final readonly class ShopExtension
{
    public function __construct(
        private ShopSettingsProvider $settings,
        private RequestStack $requestStack,
        private UrlGeneratorInterface $urlGenerator,
    ) {
    }

    #[AsTwigFunction('shop_settings')]
    public function shopSettings(): ShopSettings
    {
        return $this->settings->get();
    }

    #[AsTwigFilter('money')]
    public function formatMoney(?Money $money, ?string $locale = null): string
    {
        if (!$money instanceof Money) {
            return '';
        }
        $locale ??= $this->requestStack->getCurrentRequest()?->getLocale() ?? 'de';

        return $money->format('de' === $locale ? 'de_DE' : ('en' === $locale ? 'en_IE' : $locale));
    }

    /**
     * URL of the current page in another locale. Controllers whose URLs contain translated
     * slugs set the "_alternates" request attribute (locale => URL).
     */
    #[AsTwigFunction('alternate_url')]
    public function alternateUrl(string $locale): string
    {
        $request = $this->requestStack->getMainRequest();
        if (!$request instanceof Request) {
            return '/';
        }
        /** @var array<string, string> $alternates */
        $alternates = $request->attributes->get('_alternates', []);
        if (isset($alternates[$locale])) {
            return $alternates[$locale];
        }

        $route = $request->attributes->get('_canonical_route') ?? $request->attributes->get('_route');
        if (!\is_string($route) || str_starts_with($route, '_')) {
            return $this->urlGenerator->generate('home', ['_locale' => $locale]);
        }
        /** @var array<string, mixed> $params */
        $params = $request->attributes->get('_route_params', []);
        try {
            return $this->urlGenerator->generate($route, ['_locale' => $locale] + $params);
        } catch (\Throwable) {
            return $this->urlGenerator->generate('home', ['_locale' => $locale]);
        }
    }
}
