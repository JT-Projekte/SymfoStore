<?php

declare(strict_types=1);

namespace App\Catalog\UI\Admin;

use App\Catalog\Application\MediaUploader;
use App\Catalog\Domain\Media;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\Field;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @extends AbstractCrudController<Media>
 */
#[IsGranted('ROLE_SHOP_MANAGER')]
final class MediaCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly MediaUploader $uploader,
        private readonly EntityManagerInterface $em,
        private readonly AdminUrlGenerator $adminUrlGenerator,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return Media::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.entity.media')
            ->setEntityLabelInPlural('admin.entity.media_plural')
            ->setSearchFields(['originalFilename', 'alt'])
            ->setDefaultSort(['createdAt' => 'DESC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        $upload = Action::new('upload', 'admin.action.upload', 'fa fa-upload')
            ->linkToCrudAction('upload')
            ->createAsGlobalAction()
            ->addCssClass('btn btn-primary');

        return $actions
            ->disable(Action::NEW)
            ->add(Crud::PAGE_INDEX, $upload);
    }

    public function configureFields(string $pageName): iterable
    {
        yield Field::new('preview', 'admin.field.preview')->onlyOnIndex()
            ->setTemplatePath('admin/field/media_preview.html.twig');
        yield TextField::new('originalFilename', 'admin.field.filename')->setDisabled();
        yield TextField::new('alt', 'admin.field.alt')->setHelp('admin.help.alt');
        yield TextField::new('mimeType', 'admin.field.mime_type')->hideOnForm();
        yield IntegerField::new('width', 'admin.field.width')->hideOnForm();
        yield IntegerField::new('height', 'admin.field.height')->hideOnForm();
        yield DateTimeField::new('createdAt', 'admin.field.created_at')->hideOnForm();
    }

    #[AdminRoute(path: '/upload', name: 'upload', options: ['methods' => ['GET', 'POST']])]
    public function upload(Request $request): Response
    {
        $form = $this->createFormBuilder()
            ->add('files', FileType::class, [
                'label' => 'admin.field.files',
                'multiple' => true,
                'attr' => ['accept' => implode(',', MediaUploader::ALLOWED_MIME_TYPES)],
                'constraints' => [new Assert\Count(min: 1), new Assert\All([new Assert\Image(maxSize: '20M', mimeTypes: MediaUploader::ALLOWED_MIME_TYPES)])],
            ])
            ->add('submit', SubmitType::class, ['label' => 'admin.action.upload', 'attr' => ['class' => 'btn btn-primary']])
            ->getForm();
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var list<UploadedFile> $files */
            $files = $form->get('files')->getData();
            foreach ($files as $file) {
                $this->uploader->upload($file);
            }
            $this->em->flush();
            $this->addFlash('success', 'admin.flash.media_uploaded');

            return $this->redirect($this->adminUrlGenerator->setController(self::class)->setAction(Action::INDEX)->generateUrl());
        }

        return $this->render('admin/media_upload.html.twig', ['form' => $form]);
    }
}
