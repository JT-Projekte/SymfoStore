<?php

declare(strict_types=1);

namespace App\Order\UI\Admin;

use App\Catalog\Domain\Product;
use App\Catalog\Domain\ProductType;
use App\Order\Domain\LicenseKey;
use App\Order\Domain\OrderItem;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * License key pools of digital products: import (one key per line), overview, deleting
 * unassigned keys. Keys are assigned automatically on payment.
 *
 * @extends AbstractCrudController<LicenseKey>
 */
#[IsGranted('ROLE_SHOP_MANAGER')]
final class LicenseKeyCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly AdminUrlGenerator $adminUrls,
        private readonly TranslatorInterface $translator,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return LicenseKey::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.entity.license_key')
            ->setEntityLabelInPlural('admin.entity.license_keys')
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setSearchFields(['code'])
            ->setHelp('index', 'admin.help.license_keys');
    }

    public function configureActions(Actions $actions): Actions
    {
        $import = Action::new('import', 'admin.action.import_keys', 'fa fa-file-import')
            ->linkToUrl(fn (): string => $this->generateUrl('admin_license_key_import'))
            ->createAsGlobalAction()
            ->addCssClass('btn btn-primary');

        return $actions
            ->disable(Action::NEW, Action::EDIT)
            ->add(Crud::PAGE_INDEX, $import)
            ->update(Crud::PAGE_INDEX, Action::DELETE, static fn (Action $a): Action => $a->displayIf(static fn (LicenseKey $k): bool => !$k->isAssigned()));
    }

    public function configureFields(string $pageName): iterable
    {
        $names = [];
        foreach ($this->em->getRepository(Product::class)->findBy(['type' => [ProductType::Digital, ProductType::Service]]) as $product) {
            $names[$product->getId()->toRfc4122()] = $product->getName();
        }
        yield TextField::new('productId', 'admin.field.product')
            ->formatValue(static fn ($v, LicenseKey $k): string => $names[$k->getProductId()->toRfc4122()] ?? $k->getProductId()->toRfc4122());
        yield TextField::new('code', 'admin.field.code');
        yield TextField::new('orderItemId', 'admin.field.order')
            ->formatValue(function ($v, LicenseKey $k): string {
                if (!$k->getOrderItemId() instanceof Uuid) {
                    return '–';
                }
                $item = $this->em->find(OrderItem::class, $k->getOrderItemId());

                return $item instanceof OrderItem ? $item->getOrder()->getNumber() : '?';
            });
        yield DateTimeField::new('assignedAt', 'admin.field.assigned_at');
        yield DateTimeField::new('createdAt', 'admin.field.created_at')->hideOnIndex();
    }

    #[AdminRoute(path: '/import', name: 'import', options: ['methods' => ['GET', 'POST']])]
    public function import(Request $request): Response
    {
        $form = $this->createFormBuilder()
            ->add('product', EntityType::class, [
                'label' => 'admin.field.product',
                'class' => Product::class,
                'choice_label' => static fn (Product $p): string => $p->getName(),
                'query_builder' => static fn (EntityRepository $r): QueryBuilder => $r->createQueryBuilder('p')->where('p.type != :physical')->setParameter('physical', ProductType::Physical),
            ])
            ->add('codes', TextareaType::class, [
                'label' => 'admin.field.license_codes',
                'help' => 'admin.help.license_codes',
                'attr' => ['rows' => 12],
                'constraints' => [new Assert\NotBlank()],
            ])
            ->getForm()
            ->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $product = $form->get('product')->getData();
            \assert($product instanceof Product);
            $codes = array_values(array_unique(array_filter(array_map(trim(...), preg_split('/\R/', (string) $form->get('codes')->getData()) ?: []), static fn (string $c): bool => '' !== $c && mb_strlen($c) <= 255)));
            $existing = array_map(static fn (LicenseKey $k): string => $k->getCode(), $this->em->getRepository(LicenseKey::class)->findBy(['productId' => $product->getId()]));
            $new = array_values(array_diff($codes, $existing));
            // UUIDv7 ids keep the import order – assignment takes the oldest key first.
            foreach ($new as $code) {
                $this->em->persist(new LicenseKey($product->getId(), $code));
            }
            $this->em->flush();
            $this->addFlash('success', $this->translator->trans('admin.flash.keys_imported', ['count' => \count($new), 'skipped' => \count($codes) - \count($new)]));

            return $this->redirect($this->adminUrls->unsetAll()->setController(self::class)->setAction(Action::INDEX)->generateUrl());
        }

        return $this->render('admin/license_key_import.html.twig', ['form' => $form]);
    }
}
