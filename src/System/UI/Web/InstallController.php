<?php

declare(strict_types=1);

namespace App\System\UI\Web;

use App\System\Application\DatabaseConfigurator;
use App\System\Application\InstallData;
use App\System\Application\Installer;
use App\System\Application\Requirements;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Web installer: requirements → database (classic hosting) → shop + first admin.
 * Disabled (404) once an admin exists. Set INSTALL_TOKEN to require `/install?token=…`.
 */
final class InstallController extends AbstractController
{
    private const string TOKEN_SESSION_KEY = 'install_token_ok';

    public function __construct(
        private readonly Installer $installer,
        private readonly Requirements $requirements,
        private readonly DatabaseConfigurator $database,
        private readonly ValidatorInterface $validator,
        #[Autowire('%env(default::INSTALL_TOKEN)%')]
        private readonly ?string $token,
        #[Autowire('%symfostore.admin_path%')]
        private readonly string $adminPath,
    ) {
    }

    #[Route(path: '/install', name: 'install', methods: ['GET', 'POST'])]
    public function __invoke(Request $request): Response
    {
        if ($this->installer->isInstalled()) {
            throw $this->createNotFoundException();
        }
        $request->setLocale($request->getPreferredLanguage(['de', 'en']) ?? 'de');

        if (null !== $this->token && '' !== $this->token && !$request->getSession()->get(self::TOKEN_SESSION_KEY)) {
            if (!hash_equals($this->token, $request->query->getString('token'))) {
                return $this->render('install/token.html.twig', [], new Response(null, Response::HTTP_FORBIDDEN));
            }
            $request->getSession()->set(self::TOKEN_SESSION_KEY, true);
        }

        $checks = $this->requirements->check();
        $databaseOk = $this->installer->isDatabaseReachable();
        $data = new InstallData();
        $errors = [];
        $databaseError = null;

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('install', $request->request->getString('_token'))) {
                $errors[] = 'install.error.csrf';
            } elseif ('database' === $request->request->getString('step') && !$databaseOk && $this->database->canWrite()) {
                try {
                    $url = $this->database->test(
                        $request->request->getString('db_host', '127.0.0.1'),
                        $request->request->getInt('db_port', 3306),
                        $request->request->getString('db_name'),
                        $request->request->getString('db_user'),
                        $request->request->getString('db_password'),
                    );
                    $this->database->write($url);

                    return $this->redirectToRoute('install');
                } catch (\RuntimeException $e) {
                    $databaseError = $e->getMessage();
                }
            } elseif ('install' === $request->request->getString('step') && $databaseOk && $this->requirements->allMet($checks)) {
                $data->shopName = trim($request->request->getString('shop_name'));
                $data->companyName = trim($request->request->getString('company_name'));
                $data->contactEmail = trim($request->request->getString('contact_email'));
                $data->adminName = trim($request->request->getString('admin_name'));
                $data->adminEmail = trim($request->request->getString('admin_email'));
                $data->adminPassword = $request->request->getString('admin_password');
                $data->smallBusiness = $request->request->getBoolean('small_business');
                $data->demoData = $request->request->getBoolean('demo_data');

                foreach ($this->validator->validate($data) as $violation) {
                    $errors[] = $violation->getPropertyPath().': '.$violation->getMessage();
                }
                if ($data->adminPassword !== $request->request->getString('admin_password_repeat')) {
                    $errors[] = 'install.error.password_mismatch';
                }
                if ([] === $errors) {
                    set_time_limit(600);
                    $admin = $this->installer->install($data);
                    $request->getSession()->remove(self::TOKEN_SESSION_KEY);

                    return $this->render('install/done.html.twig', ['admin' => $admin, 'adminUrl' => '/'.$this->adminPath]);
                }
            }
        }

        return $this->render('install/index.html.twig', [
            'checks' => $checks,
            'requirementsOk' => $this->requirements->allMet($checks),
            'databaseOk' => $databaseOk,
            'canWriteEnv' => $this->database->canWrite(),
            'databaseError' => $databaseError,
            'data' => $data,
            'errors' => $errors,
        ], new Response(null, [] === $errors && null === $databaseError ? Response::HTTP_OK : Response::HTTP_UNPROCESSABLE_ENTITY));
    }
}
