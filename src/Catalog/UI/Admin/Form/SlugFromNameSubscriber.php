<?php

declare(strict_types=1);

namespace App\Catalog\UI\Admin\Form;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\String\Slugger\AsciiSlugger;

/**
 * Fills an empty "slug" field from the "name" field before validation.
 */
final class SlugFromNameSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [FormEvents::PRE_SUBMIT => 'onPreSubmit'];
    }

    public function onPreSubmit(FormEvent $event): void
    {
        $data = $event->getData();
        if (!\is_array($data)) {
            return;
        }
        $slug = trim((string) ($data['slug'] ?? ''));
        $name = trim((string) ($data['name'] ?? ''));
        $locale = (string) ($data['locale'] ?? 'de');
        $data['slug'] = '' !== $slug
            ? (string) (new AsciiSlugger($locale))->slug($slug)->lower()
            : (string) (new AsciiSlugger($locale))->slug($name)->lower();
        $event->setData($data);
    }
}
