<?php

declare(strict_types=1);

namespace App\Seo\Infrastructure;

use App\Seo\Domain\NotFoundLog;
use App\Seo\Domain\Redirect;
use Doctrine\DBAL\Connection;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Uid\Uuid;

/**
 * 404 handling: answer with a configured redirect if one exists, otherwise log the path
 * (aggregated, without personal data) for the redirect manager.
 */
#[AsEventListener(priority: 16)]
final readonly class NotFoundListener
{
    public function __construct(
        private Connection $connection,
        private ClockInterface $clock,
        private LoggerInterface $logger,
        #[Autowire('%symfostore.admin_path%')]
        private string $adminPath,
    ) {
    }

    public function __invoke(ExceptionEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || !$event->getThrowable() instanceof NotFoundHttpException || !$request->isMethodSafe()) {
            return;
        }
        $path = Redirect::normalize($request->getPathInfo());
        if ($this->isInternal($path)) {
            return;
        }

        try {
            /** @var array{id: string, to_path: string, status_code: int|string}|false $redirect */
            $redirect = $this->connection->fetchAssociative('SELECT id, to_path, status_code FROM seo_redirect WHERE from_path = ?', [$path]);
            $now = $this->clock->now()->format('Y-m-d H:i:s');
            if (false !== $redirect) {
                $this->connection->executeStatement('UPDATE seo_redirect SET hits = hits + 1, last_hit_at = ? WHERE id = ?', [$now, $redirect['id']]);
                $target = $redirect['to_path'].($request->getQueryString() ? '?'.$request->getQueryString() : '');
                $event->setResponse(new RedirectResponse($target, (int) $redirect['status_code']));

                return;
            }
            if ($this->isScannerNoise($path)) {
                return;
            }

            // Referer without query string/fragment: no personal data in the log.
            $referer = $request->headers->get('referer');
            $referer = null === $referer ? null : strtok($referer, '?#');
            $this->connection->executeStatement(
                'INSERT INTO seo_not_found (id, path, path_hash, hits, last_referer, first_seen_at, last_seen_at) VALUES (?, ?, ?, 1, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE hits = hits + 1, last_seen_at = VALUES(last_seen_at), last_referer = COALESCE(VALUES(last_referer), last_referer)',
                [Uuid::v7()->toBinary(), mb_substr($path, 0, 500), NotFoundLog::hash($path), false === $referer || null === $referer ? null : mb_substr($referer, 0, 500), $now, $now],
            );
        } catch (\Throwable $e) {
            $this->logger->warning('404 handling failed.', ['exception' => $e]);
        }
    }

    private function isInternal(string $path): bool
    {
        return 1 === preg_match('#^/(_|assets/|media/|bundles/|'.preg_quote($this->adminPath, '#').'(/|$))#i', $path);
    }

    /**
     * Vulnerability scanners probe for these; redirects still apply (old shop URLs), but
     * they are not logged so the 404 log stays useful.
     */
    private function isScannerNoise(string $path): bool
    {
        return 1 === preg_match('#(^/(wp-|\.)|\.(php|asp|aspx|env|git|sql|bak|ini|cgi)$)#i', $path);
    }
}
