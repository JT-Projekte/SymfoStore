<?php

declare(strict_types=1);

namespace App\Integration\UI\Admin;

use App\Integration\Domain\WebhookEndpoint;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Field\UrlField;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * @extends AbstractCrudController<WebhookEndpoint>
 */
#[IsGranted('ROLE_ADMIN')]
final class WebhookEndpointCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return WebhookEndpoint::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.entity.webhook')
            ->setEntityLabelInPlural('admin.entity.webhooks')
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setHelp('index', 'admin.help.webhooks');
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions->add(Crud::PAGE_INDEX, Action::DETAIL);
    }

    public function configureFields(string $pageName): iterable
    {
        yield UrlField::new('url', 'admin.field.url');
        yield ChoiceField::new('events', 'admin.field.events')
            ->setChoices(array_combine(WebhookEndpoint::EVENTS, WebhookEndpoint::EVENTS))
            ->setTranslatableChoices([])
            ->allowMultipleChoices()
            ->renderExpanded();
        yield BooleanField::new('active', 'admin.field.active');
        yield TextField::new('secret', 'admin.field.signing_secret')->onlyOnDetail()->setHelp('admin.help.webhook_secret');
        yield DateTimeField::new('lastDeliveryAt', 'admin.field.last_delivery_at')->hideOnForm();
        yield IntegerField::new('lastStatus', 'admin.field.last_status')->hideOnForm();
        yield TextField::new('lastError', 'admin.field.last_error')->onlyOnDetail();
    }
}
