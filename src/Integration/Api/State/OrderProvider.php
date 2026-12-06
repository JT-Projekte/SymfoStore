<?php

declare(strict_types=1);

namespace App\Integration\Api\State;

use ApiPlatform\Metadata\CollectionOperationInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\Pagination\Pagination;
use ApiPlatform\State\Pagination\TraversablePaginator;
use ApiPlatform\State\ProviderInterface;
use App\Integration\Api\OrderResource;
use App\Integration\Application\OrderRepresentation;
use App\Order\Domain\Order;
use Doctrine\ORM\EntityManagerInterface;

/**
 * @implements ProviderInterface<object>
 */
final readonly class OrderProvider implements ProviderInterface
{
    public function __construct(
        private EntityManagerInterface $em,
        private Pagination $pagination,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): ?object
    {
        if (!$operation instanceof CollectionOperationInterface) {
            $order = $this->em->getRepository(Order::class)->findOneBy(['number' => (string) ($uriVariables['number'] ?? '')]);

            return $order instanceof Order ? OrderResource::fromArray(OrderRepresentation::of($order)) : null;
        }

        /** @var array<string, mixed> $filters */
        $filters = $context['filters'] ?? [];
        $qb = $this->em->createQueryBuilder()->select('o')->from(Order::class, 'o')->orderBy('o.placedAt', 'ASC')->addOrderBy('o.number', 'ASC');
        foreach (['state' => 'o.state', 'paymentState' => 'o.paymentState'] as $filter => $field) {
            if (\is_string($filters[$filter] ?? null) && '' !== $filters[$filter]) {
                $qb->andWhere($field.' = :'.$filter)->setParameter($filter, $filters[$filter]);
            }
        }
        if (\is_string($filters['placedAfter'] ?? null)) {
            try {
                $qb->andWhere('o.placedAt > :after')->setParameter('after', new \DateTimeImmutable($filters['placedAfter']));
            } catch (\Exception) {
                // ignore invalid dates
            }
        }
        $page = $this->pagination->getPage($context);
        $limit = $this->pagination->getLimit($operation, $context);
        $total = (int) (clone $qb)->select('COUNT(o.id)')->resetDQLPart('orderBy')->getQuery()->getSingleScalarResult();
        /** @var list<Order> $orders */
        $orders = $qb->setFirstResult(($page - 1) * $limit)->setMaxResults($limit)->getQuery()->getResult();

        return new TraversablePaginator(
            new \ArrayIterator(array_map(static fn (Order $o): OrderResource => OrderResource::fromArray(OrderRepresentation::of($o)), $orders)),
            $page,
            $limit,
            $total,
        );
    }
}
