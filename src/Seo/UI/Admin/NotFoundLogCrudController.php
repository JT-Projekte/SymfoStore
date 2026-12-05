<?php

declare(strict_types=1);

namespace App\Seo\UI\Admin;

use App\Seo\Domain\NotFoundLog;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Aggregated 404 log (path, hits, referer – no IP addresses) with a one-click
 * "create redirect" action.
 *
 * @extends AbstractCrudController<NotFoundLog>
 */
#[IsGranted('ROLE_SHOP_MANAGER')]
final class NotFoundLogCrudController extends AbstractCrudController
{
    public function __construct(private readonly AdminUrlGenerator $adminUrls)
    {
    }

    public static function getEntityFqcn(): string
    {
        return NotFoundLog::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.entity.not_found')
            ->setEntityLabelInPlural('admin.entity.not_founds')
            ->setDefaultSort(['hits' => 'DESC'])
            ->setSearchFields(['path'])
            ->setHelp('index', 'admin.help.not_found_log');
    }

    public function configureActions(Actions $actions): Actions
    {
        $createRedirect = Action::new('createRedirect', 'admin.action.create_redirect', 'fa fa-share')
            ->linkToUrl(fn (NotFoundLog $log): string => $this->adminUrls->unsetAll()
                ->setController(RedirectCrudController::class)->setAction(Action::NEW)->set('from', $log->getPath())->generateUrl());

        return $actions
            ->disable(Action::NEW, Action::EDIT)
            ->add(Crud::PAGE_INDEX, $createRedirect);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('path', 'admin.field.path');
        yield IntegerField::new('hits', 'admin.field.hits');
        yield TextField::new('lastReferer', 'admin.field.referer')->setMaxLength(60);
        yield DateTimeField::new('firstSeenAt', 'admin.field.first_seen_at')->hideOnIndex();
        yield DateTimeField::new('lastSeenAt', 'admin.field.last_seen_at');
    }
}
