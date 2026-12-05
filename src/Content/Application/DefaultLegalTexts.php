<?php

declare(strict_types=1);

namespace App\Content\Application;

use App\Content\Domain\LegalText;
use App\Content\Domain\LegalTextType;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Installs starter legal texts so the shop works out of the box. They are clearly marked
 * as placeholders – merchants must replace them with their own texts (or import them from a
 * legal-text provider). The withdrawal policy and model form follow the statutory models
 * (Anlage 1 and 2 zu Art. 246a EGBGB). This is not legal advice.
 */
final readonly class DefaultLegalTexts
{
    private const string NOTICE_DE = '<p><strong>Hinweis:</strong> Dies ist ein Platzhaltertext von SymfoStore. Bitte ersetzen Sie ihn im Admin unter „Rechtstexte“ durch Ihren eigenen, rechtlich geprüften Text.</p>';
    private const string NOTICE_EN = '<p><strong>Note:</strong> This is a SymfoStore placeholder. Please replace it in the admin under “Legal texts” with your own, legally reviewed text.</p>';

    public function __construct(
        private LegalTextProvider $provider,
        private EntityManagerInterface $em,
    ) {
    }

    public function install(): void
    {
        foreach ($this->texts() as [$type, $locale, $title, $content]) {
            $exists = $this->em->getRepository(LegalText::class)->findOneBy(['type' => $type, 'locale' => $locale]);
            if (null === $exists) {
                $this->provider->publish($type, $locale, $title, $content, 'installer');
            }
        }
    }

    /**
     * @return list<array{LegalTextType, string, string, string}>
     */
    private function texts(): array
    {
        return [
            [LegalTextType::Imprint, 'de', 'Impressum', self::NOTICE_DE.'<p>Angaben gemäß § 5 DDG: siehe Firmenangaben in den Shop-Einstellungen.</p>'],
            [LegalTextType::Imprint, 'en', 'Imprint', self::NOTICE_EN.'<p>Information according to § 5 DDG: see the company details in the shop settings.</p>'],
            [LegalTextType::Terms, 'de', 'Allgemeine Geschäftsbedingungen', self::NOTICE_DE.'<h2>§ 1 Geltungsbereich</h2><p>Für alle Bestellungen über diesen Online-Shop gelten die nachfolgenden AGB.</p><h2>§ 2 Vertragsschluss</h2><p>Die Darstellung der Produkte stellt kein rechtlich bindendes Angebot dar. Durch Anklicken des Buttons „Zahlungspflichtig bestellen“ geben Sie eine verbindliche Bestellung ab. Die Bestätigung des Eingangs folgt unmittelbar per E-Mail.</p><h2>§ 3 Preise und Versandkosten</h2><p>Alle Preise enthalten die gesetzliche Umsatzsteuer. Zusätzlich anfallende Versandkosten werden vor Abgabe der Bestellung angezeigt.</p>'],
            [LegalTextType::Terms, 'en', 'Terms and conditions', self::NOTICE_EN.'<h2>1 Scope</h2><p>These terms apply to all orders placed in this online shop.</p><h2>2 Conclusion of contract</h2><p>By clicking “Order with obligation to pay” you place a binding order. We confirm receipt by email immediately.</p>'],
            [LegalTextType::Privacy, 'de', 'Datenschutzerklärung', self::NOTICE_DE.'<p>Wir verarbeiten personenbezogene Daten nur, soweit dies zur Bereitstellung des Shops und zur Abwicklung von Bestellungen erforderlich ist (Art. 6 Abs. 1 lit. b DSGVO). Vor Ihrer Einwilligung werden ausschließlich technisch notwendige Cookies gesetzt.</p>'],
            [LegalTextType::Privacy, 'en', 'Privacy policy', self::NOTICE_EN.'<p>We only process personal data as far as necessary to provide the shop and to fulfil orders (Art. 6 (1) (b) GDPR). Only technically necessary cookies are set before you consent.</p>'],
            [LegalTextType::Withdrawal, 'de', 'Widerrufsbelehrung', self::NOTICE_DE.<<<'HTML'
                <h2>Widerrufsrecht</h2>
                <p>Sie haben das Recht, binnen vierzehn Tagen ohne Angabe von Gründen diesen Vertrag zu widerrufen. Die Widerrufsfrist beträgt vierzehn Tage ab dem Tag, an dem Sie oder ein von Ihnen benannter Dritter, der nicht der Beförderer ist, die Waren in Besitz genommen haben bzw. hat.</p>
                <p>Um Ihr Widerrufsrecht auszuüben, müssen Sie uns mittels einer eindeutigen Erklärung (z. B. ein mit der Post versandter Brief oder E-Mail) über Ihren Entschluss, diesen Vertrag zu widerrufen, informieren. Sie können dafür das beigefügte Muster-Widerrufsformular verwenden, das jedoch nicht vorgeschrieben ist. Zur Wahrung der Widerrufsfrist reicht es aus, dass Sie die Mitteilung über die Ausübung des Widerrufsrechts vor Ablauf der Widerrufsfrist absenden.</p>
                <h2>Folgen des Widerrufs</h2>
                <p>Wenn Sie diesen Vertrag widerrufen, haben wir Ihnen alle Zahlungen, die wir von Ihnen erhalten haben, einschließlich der Lieferkosten (mit Ausnahme der zusätzlichen Kosten, die sich daraus ergeben, dass Sie eine andere Art der Lieferung als die von uns angebotene, günstigste Standardlieferung gewählt haben), unverzüglich und spätestens binnen vierzehn Tagen ab dem Tag zurückzuzahlen, an dem die Mitteilung über Ihren Widerruf dieses Vertrags bei uns eingegangen ist. Für diese Rückzahlung verwenden wir dasselbe Zahlungsmittel, das Sie bei der ursprünglichen Transaktion eingesetzt haben, es sei denn, mit Ihnen wurde ausdrücklich etwas anderes vereinbart. Wir können die Rückzahlung verweigern, bis wir die Waren wieder zurückerhalten haben oder bis Sie den Nachweis erbracht haben, dass Sie die Waren zurückgesandt haben. Sie tragen die unmittelbaren Kosten der Rücksendung der Waren.</p>
                <h2>Erlöschen des Widerrufsrechts bei digitalen Inhalten</h2>
                <p>Das Widerrufsrecht erlischt bei einem Vertrag über die Lieferung von nicht auf einem körperlichen Datenträger befindlichen digitalen Inhalten, wenn wir mit der Ausführung des Vertrags begonnen haben, nachdem Sie ausdrücklich zugestimmt haben und Ihre Kenntnis davon bestätigt haben, dass Sie Ihr Widerrufsrecht verlieren.</p>
                HTML],
            [LegalTextType::Withdrawal, 'en', 'Right of withdrawal', self::NOTICE_EN.'<h2>Right of withdrawal</h2><p>You have the right to withdraw from this contract within fourteen days without giving any reason. The withdrawal period expires after fourteen days from the day on which you acquire physical possession of the goods. To exercise the right of withdrawal, you must inform us of your decision by an unequivocal statement (e.g. a letter or email). You may use the model withdrawal form, but it is not obligatory.</p>'],
            [LegalTextType::WithdrawalForm, 'de', 'Muster-Widerrufsformular', <<<'HTML'
                <p>(Wenn Sie den Vertrag widerrufen wollen, dann füllen Sie bitte dieses Formular aus und senden Sie es zurück.)</p>
                <p>– An {company}, {address}, E-Mail: {email}:</p>
                <p>– Hiermit widerrufe(n) ich/wir (*) den von mir/uns (*) abgeschlossenen Vertrag über den Kauf der folgenden Waren (*)/die Erbringung der folgenden Dienstleistung (*)</p>
                <p>– Bestellt am (*)/erhalten am (*)</p>
                <p>– Name des/der Verbraucher(s)</p>
                <p>– Anschrift des/der Verbraucher(s)</p>
                <p>– Unterschrift des/der Verbraucher(s) (nur bei Mitteilung auf Papier)</p>
                <p>– Datum</p>
                <p>(*) Unzutreffendes streichen.</p>
                HTML],
            [LegalTextType::WithdrawalForm, 'en', 'Model withdrawal form', '<p>(Complete and return this form only if you wish to withdraw from the contract.)</p><p>– To {company}, {address}, email: {email}:</p><p>– I/We (*) hereby give notice that I/We (*) withdraw from my/our (*) contract of sale of the following goods (*)/for the provision of the following service (*),</p><p>– Ordered on (*)/received on (*)</p><p>– Name of consumer(s)</p><p>– Address of consumer(s)</p><p>– Signature of consumer(s) (only if this form is notified on paper)</p><p>– Date</p><p>(*) Delete as appropriate.</p>'],
            [LegalTextType::ShippingPayment, 'de', 'Versand und Zahlung', '<p>Wir liefern innerhalb Deutschlands und in die EU. Die aktuellen Versandkosten und Zahlungsarten finden Sie unten auf dieser Seite.</p>'],
            [LegalTextType::ShippingPayment, 'en', 'Shipping and payment', '<p>We ship within Germany and to the EU. Current shipping costs and payment methods are listed below.</p>'],
        ];
    }
}
