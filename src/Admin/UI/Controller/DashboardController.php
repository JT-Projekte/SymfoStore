<?php

declare(strict_types=1);

namespace App\Admin\UI\Controller;

use App\Admin\Domain\AdminUser;
use App\Admin\UI\Admin\AdminUserCrudController;
use App\Admin\UI\Admin\AuditLogCrudController;
use App\Catalog\UI\Admin\CategoryCrudController;
use App\Catalog\UI\Admin\ManufacturerCrudController;
use App\Catalog\UI\Admin\MediaCrudController;
use App\Catalog\UI\Admin\ProductCrudController;
use App\Catalog\UI\Admin\ProductFileCrudController;
use App\Catalog\UI\Admin\PropertyCrudController;
use App\Catalog\UI\Admin\ReviewCrudController;
use App\Content\UI\Admin\LegalTextCrudController;
use App\Content\UI\Admin\PageCrudController;
use App\Content\UI\Admin\TranslationOverrideCrudController;
use App\Customer\UI\Admin\CustomerCrudController;
use App\Customer\UI\Admin\CustomerGroupCrudController;
use App\Integration\UI\Admin\ApiTokenCrudController;
use App\Integration\UI\Admin\WebhookEndpointCrudController;
use App\Marketing\UI\Admin\NewsletterSubscriberCrudController;
use App\Order\UI\Admin\LicenseKeyCrudController;
use App\Order\UI\Admin\OrderCrudController;
use App\Order\UI\Admin\OrderReturnCrudController;
use App\Payment\UI\Admin\PaymentMethodCrudController;
use App\Pricing\UI\Admin\CouponCrudController;
use App\Pricing\UI\Admin\PromotionCrudController;
use App\Pricing\UI\Admin\TaxClassCrudController;
use App\Seo\UI\Admin\NotFoundLogCrudController;
use App\Seo\UI\Admin\RedirectCrudController;
use App\Shipping\UI\Admin\ShippingMethodCrudController;
use App\Shipping\UI\Admin\ShippingZoneCrudController;
use Doctrine\DBAL\Connection;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Assets;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Config\UserMenu;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\User\UserInterface;

#[AdminDashboard(routePath: '/%symfostore.admin_path%', routeName: 'admin')]
final class DashboardController extends AbstractDashboardController
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public function index(): Response
    {
        $count = fn (string $sql): int => (int) $this->connection->fetchOne($sql);

        return $this->render('admin/dashboard.html.twig', [
            'stats' => [
                'products' => $count('SELECT COUNT(*) FROM product WHERE deleted_at IS NULL'),
                'active_products' => $count('SELECT COUNT(*) FROM product WHERE deleted_at IS NULL AND active = 1'),
                'categories' => $count('SELECT COUNT(*) FROM category'),
                'customers' => $count('SELECT COUNT(*) FROM customer WHERE deleted_at IS NULL'),
                'open_orders' => $count("SELECT COUNT(*) FROM shop_order WHERE state IN ('new', 'paid', 'processing')"),
                'revenue_30_days' => $count("SELECT COALESCE(SUM(total - refunded_total), 0) FROM shop_order WHERE payment_state IN ('paid', 'partially_refunded') AND placed_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)"),
                'low_stock' => $count('SELECT COUNT(*) FROM stock_item WHERE tracked = 1 AND on_hand - reserved <= low_stock_threshold'),
            ],
        ]);
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()
            ->setTitle('SymfoStore')
            ->setFaviconPath('favicon.svg')
            ->setTranslationDomain('messages')
            ->setLocales(['de' => 'Deutsch', 'en' => 'English'])
            ->renderContentMaximized();
    }

    public function configureCrud(): Crud
    {
        return Crud::new()
            ->setPaginatorPageSize(30)
            ->setDateTimeFormat('dd.MM.yyyy HH:mm')
            ->showEntityActionsInlined();
    }

    public function configureAssets(): Assets
    {
        return Assets::new()->addCssFile('styles/admin.css')->addAssetMapperEntry('admin');
    }

    public function configureUserMenu(UserInterface $user): UserMenu
    {
        $menu = parent::configureUserMenu($user);
        if ($user instanceof AdminUser) {
            $menu->setName($user->getName());
        }

        return $menu;
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('admin.menu.dashboard', 'fa fa-gauge');

        yield MenuItem::section('admin.menu.sales')->setPermission('ROLE_BACKOFFICE');
        yield MenuItem::linkTo(OrderCrudController::class, 'admin.menu.orders', 'fa fa-receipt')->setPermission('ROLE_BACKOFFICE');
        yield MenuItem::linkTo(OrderReturnCrudController::class, 'admin.menu.returns', 'fa fa-rotate-left')->setPermission('ROLE_SUPPORT');
        yield MenuItem::linkTo(LicenseKeyCrudController::class, 'admin.menu.license_keys', 'fa fa-key')->setPermission('ROLE_SHOP_MANAGER');
        yield MenuItem::linkTo(CouponCrudController::class, 'admin.menu.coupons', 'fa fa-ticket')->setPermission('ROLE_SHOP_MANAGER');
        yield MenuItem::linkTo(PromotionCrudController::class, 'admin.menu.promotions', 'fa fa-tags')->setPermission('ROLE_SHOP_MANAGER');
        yield MenuItem::linkTo(NewsletterSubscriberCrudController::class, 'admin.menu.newsletter', 'fa fa-envelope-open-text')->setPermission('ROLE_SHOP_MANAGER');

        yield MenuItem::section('admin.menu.catalog')->setPermission('ROLE_SHOP_MANAGER');
        yield MenuItem::linkTo(ProductCrudController::class, 'admin.menu.products', 'fa fa-shirt')->setPermission('ROLE_SHOP_MANAGER');
        yield MenuItem::linkTo(CategoryCrudController::class, 'admin.menu.categories', 'fa fa-sitemap')->setPermission('ROLE_SHOP_MANAGER');
        yield MenuItem::linkTo(PropertyCrudController::class, 'admin.menu.properties', 'fa fa-tags')->setPermission('ROLE_SHOP_MANAGER');
        yield MenuItem::linkTo(ManufacturerCrudController::class, 'admin.menu.manufacturers', 'fa fa-industry')->setPermission('ROLE_SHOP_MANAGER');
        yield MenuItem::linkTo(MediaCrudController::class, 'admin.menu.media', 'fa fa-images')->setPermission('ROLE_SHOP_MANAGER');
        yield MenuItem::linkTo(ProductFileCrudController::class, 'admin.menu.product_files', 'fa fa-file-arrow-down')->setPermission('ROLE_SHOP_MANAGER');
        yield MenuItem::linkTo(ReviewCrudController::class, 'admin.menu.reviews', 'fa fa-star')->setPermission('ROLE_SUPPORT');

        yield MenuItem::section('admin.menu.customers')->setPermission('ROLE_SUPPORT');
        yield MenuItem::linkTo(CustomerCrudController::class, 'admin.menu.customers', 'fa fa-users')->setPermission('ROLE_SUPPORT');
        yield MenuItem::linkTo(CustomerGroupCrudController::class, 'admin.menu.customer_groups', 'fa fa-user-group')->setPermission('ROLE_SHOP_MANAGER');

        yield MenuItem::linkTo(PageCrudController::class, 'admin.menu.pages', 'fa fa-newspaper')->setPermission('ROLE_SHOP_MANAGER');

        yield MenuItem::section('admin.menu.seo')->setPermission('ROLE_SHOP_MANAGER');
        yield MenuItem::linkTo(RedirectCrudController::class, 'admin.menu.redirects', 'fa fa-share')->setPermission('ROLE_SHOP_MANAGER');
        yield MenuItem::linkTo(NotFoundLogCrudController::class, 'admin.menu.not_found_log', 'fa fa-link-slash')->setPermission('ROLE_SHOP_MANAGER');

        yield MenuItem::section('admin.menu.system')->setPermission('ROLE_SHOP_MANAGER');
        yield MenuItem::linkTo(ShippingMethodCrudController::class, 'admin.menu.shipping_methods', 'fa fa-truck')->setPermission('ROLE_SHOP_MANAGER');
        yield MenuItem::linkTo(ShippingZoneCrudController::class, 'admin.menu.shipping_zones', 'fa fa-globe')->setPermission('ROLE_SHOP_MANAGER');
        yield MenuItem::linkTo(PaymentMethodCrudController::class, 'admin.menu.payment_methods', 'fa fa-credit-card')->setPermission('ROLE_ADMIN');
        yield MenuItem::linkTo(LegalTextCrudController::class, 'admin.menu.legal_texts', 'fa fa-scale-balanced')->setPermission('ROLE_ADMIN');
        yield MenuItem::linkTo(TranslationOverrideCrudController::class, 'admin.menu.text_overrides', 'fa fa-language')->setPermission('ROLE_ADMIN');
        yield MenuItem::linkTo(TaxClassCrudController::class, 'admin.menu.tax_classes', 'fa fa-percent')->setPermission('ROLE_ADMIN');
        yield MenuItem::linkToRoute('admin.menu.settings', 'fa fa-gear', 'admin_settings')->setPermission('ROLE_ADMIN');
        yield MenuItem::linkTo(AdminUserCrudController::class, 'admin.menu.admin_users', 'fa fa-user-shield')->setPermission('ROLE_ADMIN');
        yield MenuItem::linkTo(AuditLogCrudController::class, 'admin.menu.audit_log', 'fa fa-clipboard-list')->setPermission('ROLE_ADMIN');
        yield MenuItem::linkTo(ApiTokenCrudController::class, 'admin.menu.api_tokens', 'fa fa-key')->setPermission('ROLE_ADMIN');
        yield MenuItem::linkTo(WebhookEndpointCrudController::class, 'admin.menu.webhooks', 'fa fa-satellite-dish')->setPermission('ROLE_ADMIN');
        yield MenuItem::linkToUrl('admin.menu.storefront', 'fa fa-store', '/')->setLinkTarget('_blank');
    }
}
