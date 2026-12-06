<?php

declare(strict_types=1);

namespace App\Seo\UI\Admin;

use App\Seo\Domain\NotFoundLog;
use App\Seo\Domain\Redirect;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Manual 301/302 redirects (e.g. URLs of a previous shop system). Renamed products and
 * categories are redirected automatically via the slug history.
 *
 * @extends AbstractCrudController<Redirect>
 */
#[IsGranted('ROLE_SHOP_MANAGER')]
final class RedirectCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Redirect::class;
    }

    public function createEntity(string $entityFqcn): Redirect
    {
        // Prefilled from the 404 log ("create redirect").
        $from = (string) $this->getContext()?->getRequest()->query->get('from', '');

        return new Redirect($from);
    }

    public function persistEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        \assert($entityInstance instanceof Redirect);
        parent::persistEntity($entityManager, $entityInstance);
        // The path is handled now: drop it from the 404 log.
        $entityManager->createQueryBuilder()->delete(NotFoundLog::class, 'n')
            ->where('n.pathHash = :hash')->setParameter('hash', NotFoundLog::hash($entityInstance->getFromPath()))
            ->getQuery()->execute();
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.entity.redirect')
            ->setEntityLabelInPlural('admin.entity.redirects')
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setSearchFields(['fromPath', 'toPath'])
            ->setHelp('index', 'admin.help.redirects');
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('fromPath', 'admin.field.from_path')->setHelp('admin.help.from_path');
        yield TextField::new('toPath', 'admin.field.to_path')->setHelp('admin.help.to_path');
        yield ChoiceField::new('statusCode', 'admin.field.status_code')->setChoices(['admin.redirect.permanent' => 301, 'admin.redirect.temporary' => 302]);
        yield IntegerField::new('hits', 'admin.field.hits')->onlyOnIndex();
        yield DateTimeField::new('lastHitAt', 'admin.field.last_hit_at')->onlyOnIndex();
    }
}
