<?php

declare(strict_types=1);

namespace App\Cart\Application;

use App\Cart\Domain\Cart;
use App\Cart\Domain\CartItem;
use App\Catalog\Domain\ProductVariant;
use App\Inventory\Application\StockQuery;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\Uid\Uuid;

/**
 * Write side of the Cart module. Stock is checked on every change; prices are always
 * computed live (see CartTotalsCalculator) and never stored in the cart.
 */
final readonly class CartService
{
    public function __construct(
        private EntityManagerInterface $em,
        private CartProvider $carts,
        private StockQuery $stock,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @throws CartException
     */
    public function add(string $variantId, int $quantity): Cart
    {
        if (!Uuid::isValid($variantId) || $quantity < 1) {
            throw new CartException('cart.error.invalid');
        }
        $variant = $this->em->find(ProductVariant::class, Uuid::fromString($variantId));
        if (!$variant instanceof ProductVariant || !$variant->isActive() || !$variant->getProduct()->isPurchasable()) {
            throw new CartException('cart.error.unavailable');
        }

        $cart = $this->carts->currentOrCreate();
        $inCart = $cart->findItem($variant)?->getQuantity() ?? 0;
        $this->assertAvailable($variant, $inCart + $quantity);

        $cart->add($variant, $quantity, $this->clock->now());
        $this->em->flush();

        return $cart;
    }

    /**
     * @throws CartException
     */
    public function changeQuantity(string $itemId, int $quantity): Cart
    {
        $cart = $this->carts->current() ?? throw new CartException('cart.error.invalid');
        $item = $cart->findItemById($itemId) ?? throw new CartException('cart.error.invalid');
        if ($quantity > 0) {
            $this->assertAvailable($item->getVariant(), $quantity);
        }
        $cart->changeQuantity($item, $quantity, $this->clock->now());
        $this->em->flush();

        return $cart;
    }

    public function remove(string $itemId): ?Cart
    {
        $cart = $this->carts->current();
        $item = $cart?->findItemById($itemId);
        if ($cart instanceof Cart && $item instanceof CartItem) {
            $cart->remove($item, $this->clock->now());
            $this->em->flush();
        }

        return $cart;
    }

    public function applyCoupon(?string $code): ?Cart
    {
        $cart = $this->carts->current();
        if ($cart instanceof Cart) {
            $cart->applyCoupon($code);
            $this->em->flush();
        }

        return $cart;
    }

    /**
     * @throws CartException
     */
    private function assertAvailable(ProductVariant $variant, int $quantity): void
    {
        if ($quantity > Cart::MAX_QUANTITY_PER_ITEM) {
            throw new CartException('cart.error.max_quantity', ['max' => Cart::MAX_QUANTITY_PER_ITEM]);
        }
        $available = $this->stock->availableFor($variant->getId());
        if (null !== $available && $available < $quantity) {
            throw new CartException($available > 0 ? 'cart.error.only_n_available' : 'cart.error.out_of_stock', ['count' => $available]);
        }
    }
}
