<?php

declare(strict_types=1);

namespace App\Settings\UI\Admin;

use App\Settings\Application\ShopSettingsProvider;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
final class SettingsController extends AbstractController
{
    #[AdminRoute(path: '/settings', name: 'settings', options: ['methods' => ['GET', 'POST']])]
    public function __invoke(Request $request, ShopSettingsProvider $settings, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(ShopSettingsType::class, $settings->getForUpdate());
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'admin.flash.settings_saved');

            return $this->redirectToRoute('admin_settings');
        }

        return $this->render('admin/settings.html.twig', ['form' => $form]);
    }
}
