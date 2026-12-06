<?php

declare(strict_types=1);

namespace App\Content\UI\Storefront;

use App\Content\Domain\Page;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PageController extends AbstractController
{
    private const int PER_PAGE = 12;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ClockInterface $clock,
    ) {
    }

    #[Route(path: ['de' => '/blog', 'en' => '/en/blog'], name: 'blog_index', methods: ['GET'])]
    public function blog(Request $request): Response
    {
        $page = max(1, $request->query->getInt('page', 1));
        $qb = $this->em->createQueryBuilder()->select('p')->from(Page::class, 'p')
            ->where('p.type = :type')->andWhere('p.locale = :locale')->andWhere('p.active = true')->andWhere('p.publishedAt <= :now')
            ->setParameter('type', Page::POST)->setParameter('locale', $request->getLocale())->setParameter('now', $this->clock->now())
            ->orderBy('p.publishedAt', 'DESC');
        $total = (int) (clone $qb)->select('COUNT(p.id)')->resetDQLPart('orderBy')->getQuery()->getSingleScalarResult();
        $posts = $qb->setFirstResult(($page - 1) * self::PER_PAGE)->setMaxResults(self::PER_PAGE)->getQuery()->getResult();
        if ($page > 1 && [] === $posts) {
            throw $this->createNotFoundException();
        }

        return $this->render('storefront/content/blog.html.twig', [
            'posts' => $posts,
            'page' => $page,
            'pages' => max(1, (int) ceil($total / self::PER_PAGE)),
        ])->setPublic()->setMaxAge(0)->setSharedMaxAge(300);
    }

    #[Route(path: ['de' => '/blog/{slug}', 'en' => '/en/blog/{slug}'], name: 'blog_post', requirements: ['slug' => '[a-z0-9]+(?:-[a-z0-9]+)*'], methods: ['GET'])]
    public function post(Request $request, string $slug): Response
    {
        return $this->show($request, Page::POST, $slug);
    }

    #[Route(path: ['de' => '/info/{slug}', 'en' => '/en/info/{slug}'], name: 'content_page', requirements: ['slug' => '[a-z0-9]+(?:-[a-z0-9]+)*'], methods: ['GET'])]
    public function page(Request $request, string $slug): Response
    {
        return $this->show($request, Page::PAGE, $slug);
    }

    private function show(Request $request, string $type, string $slug): Response
    {
        $page = $this->em->getRepository(Page::class)->findOneBy(['type' => $type, 'locale' => $request->getLocale(), 'slug' => $slug]);
        if (!$page instanceof Page || !$page->isPublished($this->clock->now())) {
            throw $this->createNotFoundException();
        }

        return $this->render('storefront/content/page.html.twig', ['page' => $page])
            ->setPublic()->setMaxAge(0)->setSharedMaxAge(300);
    }
}
