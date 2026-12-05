<?php

declare(strict_types=1);

namespace App\Content\UI\Storefront;

use App\Content\Application\LegalTextProvider;
use App\Content\Domain\LegalText;
use App\Content\Domain\LegalTextType;
use App\Settings\Application\ShopSettingsProvider;
use App\Shipping\Application\ShippingCalculator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class LegalPageController extends AbstractController
{
    public function __construct(
        private readonly LegalTextProvider $texts,
        private readonly ShopSettingsProvider $settings,
    ) {
    }

    #[Route(path: ['de' => '/impressum', 'en' => '/en/imprint'], name: 'legal_imprint', methods: ['GET'])]
    public function imprint(Request $request): Response
    {
        return $this->page($request, LegalTextType::Imprint);
    }

    #[Route(path: ['de' => '/agb', 'en' => '/en/terms'], name: 'legal_terms', methods: ['GET'])]
    public function terms(Request $request): Response
    {
        return $this->page($request, LegalTextType::Terms);
    }

    #[Route(path: ['de' => '/datenschutz', 'en' => '/en/privacy'], name: 'legal_privacy', methods: ['GET'])]
    public function privacy(Request $request): Response
    {
        return $this->page($request, LegalTextType::Privacy);
    }

    #[Route(path: ['de' => '/widerrufsbelehrung', 'en' => '/en/right-of-withdrawal'], name: 'legal_withdrawal', methods: ['GET'])]
    public function withdrawal(Request $request): Response
    {
        return $this->page($request, LegalTextType::Withdrawal);
    }

    #[Route(path: ['de' => '/widerrufsformular', 'en' => '/en/withdrawal-form'], name: 'legal_withdrawal_form', methods: ['GET'])]
    public function withdrawalForm(Request $request): Response
    {
        return $this->page($request, LegalTextType::WithdrawalForm);
    }

    #[Route(path: ['de' => '/versand-und-zahlung', 'en' => '/en/shipping-and-payment'], name: 'legal_shipping_payment', methods: ['GET'])]
    public function shippingPayment(Request $request, ShippingCalculator $shipping): Response
    {
        return $this->page($request, LegalTextType::ShippingPayment, ['shipping_methods' => $shipping->activeMethods()]);
    }

    /**
     * @param array<string, mixed> $extra
     */
    private function page(Request $request, LegalTextType $type, array $extra = []): Response
    {
        $text = $this->texts->current($type, $request->getLocale());
        if (!$text instanceof LegalText) {
            throw $this->createNotFoundException();
        }
        $settings = $this->settings->get();
        $content = strtr($text->getContent(), [
            '{company}' => htmlspecialchars($settings->companyName),
            '{address}' => htmlspecialchars($settings->fullAddress()),
            '{email}' => htmlspecialchars($settings->contactEmail),
        ]);

        $response = $this->render('storefront/content/legal.html.twig', ['text' => $text, 'content' => $content, 'type' => $type->value] + $extra);

        return $response->setPublic()->setMaxAge(0)->setSharedMaxAge(3600);
    }
}
