<?php

declare(strict_types=1);

namespace App\Order\UI\Storefront;

use App\Catalog\Application\ProductFiles;
use App\Catalog\Domain\ProductFile;
use App\Order\Application\DigitalDelivery;
use App\Order\Domain\OrderItem;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

/**
 * Download via signed, expiring link (account, order confirmation page and payment mail).
 */
final class DigitalDownloadController extends AbstractController
{
    #[Route(path: '/download/{itemId}/{fileId}', name: 'digital_download', requirements: ['itemId' => '[0-9a-f-]{36}', 'fileId' => '[0-9a-f-]{36}'], methods: ['GET'])]
    public function __invoke(Request $request, string $itemId, string $fileId, UriSigner $signer, EntityManagerInterface $em, ProductFiles $files, DigitalDelivery $delivery): Response
    {
        if (!$signer->checkRequest($request)) {
            return $this->render('storefront/order/download_expired.html.twig', [], new Response(null, Response::HTTP_GONE));
        }
        $item = $em->find(OrderItem::class, Uuid::fromString($itemId));
        $file = $files->find($fileId);
        if (!$item instanceof OrderItem || !$file instanceof ProductFile || !$item->isDigital()
            || !$delivery->isDeliverable($item->getOrder()) || !$file->getProduct()->getId()->equals($item->getProductId() ?? Uuid::v4())) {
            throw $this->createNotFoundException();
        }
        if (0 === $delivery->remainingDownloads($item)) {
            return $this->render('storefront/order/download_expired.html.twig', ['limitReached' => true], new Response(null, Response::HTTP_GONE));
        }
        $item->recordDownload();
        $em->flush();

        $stream = $files->stream($file);
        $response = new StreamedResponse(static function () use ($stream): void {
            fpassthru($stream);
            fclose($stream);
        });
        $response->headers->set('Content-Type', $file->getMimeType());
        $response->headers->set('Content-Length', (string) $file->getSize());
        $response->headers->set('Content-Disposition', HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $file->getFilename()));
        $response->headers->set('X-Robots-Tag', 'noindex');

        return $response->setPrivate();
    }
}
