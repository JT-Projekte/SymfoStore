<?php

declare(strict_types=1);

namespace App\Marketing\UI\Admin;

use App\Marketing\Domain\NewsletterSubscriber;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\ChoiceFilter;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * @extends AbstractCrudController<NewsletterSubscriber>
 */
#[IsGranted('ROLE_SHOP_MANAGER')]
final class NewsletterSubscriberCrudController extends AbstractCrudController
{
    private const array STATES = [
        'newsletter.status.pending' => NewsletterSubscriber::PENDING,
        'newsletter.status.confirmed' => NewsletterSubscriber::CONFIRMED,
        'newsletter.status.unsubscribed' => NewsletterSubscriber::UNSUBSCRIBED,
    ];

    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public static function getEntityFqcn(): string
    {
        return NewsletterSubscriber::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.entity.newsletter_subscriber')
            ->setEntityLabelInPlural('admin.entity.newsletter_subscribers')
            ->setDefaultSort(['subscribedAt' => 'DESC'])
            ->setSearchFields(['email'])
            ->setHelp('index', 'admin.help.newsletter');
    }

    public function configureActions(Actions $actions): Actions
    {
        $export = Action::new('exportCsv', 'admin.action.export_csv', 'fa fa-file-csv')
            ->linkToUrl(fn (): string => $this->generateUrl('admin_newsletter_subscriber_export'))
            ->createAsGlobalAction();

        return $actions->disable(Action::NEW, Action::EDIT)->add(Crud::PAGE_INDEX, Action::DETAIL)->add(Crud::PAGE_INDEX, $export);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add(ChoiceFilter::new('status', 'admin.field.state')->setChoices(self::STATES));
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('email', 'admin.field.email');
        yield ChoiceField::new('status', 'admin.field.state')->setChoices(self::STATES)->renderAsBadges([
            NewsletterSubscriber::PENDING => 'warning', NewsletterSubscriber::CONFIRMED => 'success', NewsletterSubscriber::UNSUBSCRIBED => 'secondary',
        ]);
        yield TextField::new('source', 'admin.field.source');
        yield TextField::new('locale', 'admin.field.locale')->onlyOnDetail();
        yield DateTimeField::new('subscribedAt', 'admin.field.subscribed_at');
        yield DateTimeField::new('confirmedAt', 'admin.field.confirmed_at');
        yield TextField::new('confirmationIp', 'admin.field.confirmation_ip')->onlyOnDetail();
        yield DateTimeField::new('unsubscribedAt', 'admin.field.unsubscribed_at')->onlyOnDetail();
        yield TextareaField::new('consentText', 'admin.field.consent_text')->onlyOnDetail();
    }

    /**
     * Confirmed subscribers incl. consent proof, e.g. for importing into another tool.
     */
    #[AdminRoute(path: '/export', name: 'export')]
    public function export(): StreamedResponse
    {
        $subscribers = $this->em->getRepository(NewsletterSubscriber::class)->findBy(['status' => NewsletterSubscriber::CONFIRMED], ['confirmedAt' => 'ASC']);
        $response = new StreamedResponse(static function () use ($subscribers): void {
            $out = fopen('php://output', 'w');
            \assert(false !== $out);
            fputcsv($out, ['email', 'locale', 'source', 'subscribed_at', 'confirmed_at', 'consent'], ';', '"', '');
            foreach ($subscribers as $s) {
                fputcsv($out, [$s->getEmail(), $s->getLocale(), $s->getSource(), $s->getSubscribedAt()->format(\DATE_ATOM), $s->getConfirmedAt()?->format(\DATE_ATOM), $s->getConsentText()], ';', '"', '');
            }
            fclose($out);
        });
        $response->headers->set('Content-Type', 'text/csv; charset=UTF-8');
        $response->headers->set('Content-Disposition', HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, 'newsletter-'.date('Y-m-d').'.csv'));

        return $response->setPrivate();
    }
}
