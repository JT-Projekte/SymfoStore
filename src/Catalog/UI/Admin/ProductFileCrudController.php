<?php

declare(strict_types=1);

namespace App\Catalog\UI\Admin;

use App\Catalog\Application\ProductFiles;
use App\Catalog\Domain\Product;
use App\Catalog\Domain\ProductFile;
use App\Catalog\Domain\ProductType;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Download files of digital products (stored outside the web root).
 *
 * @extends AbstractCrudController<ProductFile>
 */
#[IsGranted('ROLE_SHOP_MANAGER')]
final class ProductFileCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly ProductFiles $files,
        private readonly EntityManagerInterface $em,
        private readonly AdminUrlGenerator $urls,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return ProductFile::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.entity.product_file')
            ->setEntityLabelInPlural('admin.entity.product_files')
            ->setDefaultSort(['createdAt' => 'DESC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        $upload = Action::new('upload', 'admin.action.upload', 'fa fa-upload')->linkToCrudAction('upload')->createAsGlobalAction()->addCssClass('btn btn-primary');

        return $actions->disable(Action::NEW, Action::EDIT)->add(Crud::PAGE_INDEX, $upload);
    }

    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('product', 'admin.field.product');
        yield TextField::new('filename', 'admin.field.filename');
        yield TextField::new('mimeType', 'admin.field.mime_type');
        yield IntegerField::new('size', 'admin.field.size');
        yield DateTimeField::new('createdAt', 'admin.field.created_at');
    }

    #[AdminRoute(path: '/upload', name: 'upload', options: ['methods' => ['GET', 'POST']])]
    public function upload(Request $request): Response
    {
        $form = $this->createFormBuilder()
            ->add('product', EntityType::class, [
                'label' => 'admin.field.product',
                'class' => Product::class,
                'query_builder' => static fn (EntityRepository $r): QueryBuilder => $r->createQueryBuilder('p')->where('p.type != :physical')->setParameter('physical', ProductType::Physical),
            ])
            ->add('file', FileType::class, ['label' => 'admin.field.files', 'constraints' => [new Assert\NotNull(), new Assert\File(maxSize: '512M')]])
            ->getForm();
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $product = $form->get('product')->getData();
            $file = $form->get('file')->getData();
            if ($product instanceof Product && $file instanceof UploadedFile) {
                $this->files->attach($product, $file);
                $this->em->flush();
                $this->addFlash('success', 'admin.flash.media_uploaded');
            }

            return $this->redirect($this->urls->setController(self::class)->setAction(Action::INDEX)->generateUrl());
        }

        return $this->render('admin/media_upload.html.twig', ['form' => $form]);
    }
}
