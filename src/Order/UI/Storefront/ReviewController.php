<?php

declare(strict_types=1);

namespace App\Order\UI\Storefront;

use App\Catalog\Domain\Product;
use App\Catalog\Domain\Review;
use App\Customer\Domain\Customer;
use App\Order\Domain\OrderItem;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Reviews can only be written for purchased (paid) items – one per order item.
 */
#[IsGranted('ROLE_CUSTOMER')]
final class ReviewController extends AbstractController
{
    #[Route(path: ['de' => '/konto/bewertung/{itemId}', 'en' => '/en/account/review/{itemId}'], name: 'account_review', requirements: ['itemId' => '[0-9a-f-]{36}'], methods: ['GET', 'POST'])]
    public function __invoke(Request $request, string $itemId, EntityManagerInterface $em, ValidatorInterface $validator, ClockInterface $clock): Response
    {
        $customer = $this->getUser();
        \assert($customer instanceof Customer);
        $item = $em->find(OrderItem::class, Uuid::fromString($itemId));
        $order = $item?->getOrder();
        if (!$item instanceof OrderItem || null === $order || $order->getCustomer() !== $customer || !$order->isPaid() || $order->isCancelled() || !$item->getProductId() instanceof Uuid) {
            throw $this->createNotFoundException();
        }
        $product = $em->find(Product::class, $item->getProductId());
        if (!$product instanceof Product) {
            throw $this->createNotFoundException();
        }
        if (null !== $em->getRepository(Review::class)->findOneBy(['orderItemId' => $item->getId()])) {
            $this->addFlash('info', 'review.already_written');

            return $this->redirectToRoute('account_order', ['number' => $order->getNumber()]);
        }

        $errors = [];
        $values = [
            'rating' => $request->request->getInt('rating'),
            'title' => trim($request->request->getString('title')),
            'body' => trim($request->request->getString('body')),
            'authorName' => trim($request->request->getString('author_name', $customer->getFirstName().' '.mb_substr($customer->getLastName(), 0, 1).'.')),
        ];
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('review', $request->request->getString('_token'))) {
                $errors[] = 'flash.invalid_csrf';
            } else {
                $review = new Review($product, $customer, $item->getId(), $values['rating'], '' === $values['title'] ? null : $values['title'], $values['body'], $values['authorName'], $request->getLocale(), $clock->now());
                foreach ($validator->validate($review) as $violation) {
                    $errors[] = $violation->getMessage();
                }
                if ([] === $errors) {
                    $em->persist($review);
                    $em->flush();
                    $this->addFlash('success', 'review.thanks');

                    return $this->redirectToRoute('account_order', ['number' => $order->getNumber()]);
                }
            }
        }

        return $this->render('storefront/customer/account/review.html.twig', [
            'item' => $item,
            'order' => $order,
            'values' => $values,
            'errors' => $errors,
        ], new Response(null, [] === $errors ? 200 : 422))->setPrivate();
    }
}
