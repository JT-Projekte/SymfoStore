<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261205172119 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE cart (id BINARY(16) NOT NULL, token VARCHAR(64) NOT NULL, coupon_code VARCHAR(40) DEFAULT NULL, locale VARCHAR(5) NOT NULL, email VARCHAR(180) DEFAULT NULL, billing_address JSON DEFAULT NULL, shipping_address JSON DEFAULT NULL, shipping_method_code VARCHAR(50) DEFAULT NULL, payment_method_code VARCHAR(50) DEFAULT NULL, customer_note LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, last_activity_at DATETIME NOT NULL, customer_id BINARY(16) DEFAULT NULL, UNIQUE INDEX UNIQ_BA388B75F37A13B (token), INDEX idx_cart_activity (last_activity_at), INDEX IDX_BA388B79395C3F3 (customer_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE cart_item (id BINARY(16) NOT NULL, quantity INT NOT NULL, added_at DATETIME NOT NULL, cart_id BINARY(16) NOT NULL, variant_id BINARY(16) NOT NULL, UNIQUE INDEX uniq_cart_item_variant (cart_id, variant_id), INDEX IDX_F0FE25271AD5CDBF (cart_id), INDEX IDX_F0FE25273B69A9AF (variant_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE coupon (id BINARY(16) NOT NULL, code VARCHAR(40) NOT NULL, type VARCHAR(20) NOT NULL, value INT NOT NULL, description VARCHAR(255) DEFAULT NULL, active TINYINT NOT NULL, min_order_value INT DEFAULT NULL, valid_from DATETIME DEFAULT NULL, valid_until DATETIME DEFAULT NULL, usage_limit INT DEFAULT NULL, per_customer_limit INT DEFAULT NULL, used_count INT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_64BF3F0277153098 (code), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE coupon_redemption (id BINARY(16) NOT NULL, order_id BINARY(16) NOT NULL, customer_email VARCHAR(180) NOT NULL, redeemed_at DATETIME NOT NULL, coupon_id BINARY(16) NOT NULL, INDEX idx_coupon_redemption_email (coupon_id, customer_email), INDEX IDX_4DC2052266C5951B (coupon_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE credit_note (id BINARY(16) NOT NULL, number VARCHAR(32) NOT NULL, issued_at DATETIME NOT NULL, currency VARCHAR(3) NOT NULL, total INT NOT NULL, tax_total INT NOT NULL, reason VARCHAR(255) NOT NULL, document JSON NOT NULL, pdf_path VARCHAR(255) NOT NULL, order_id BINARY(16) NOT NULL, invoice_id BINARY(16) DEFAULT NULL, UNIQUE INDEX UNIQ_C87F452996901F54 (number), INDEX IDX_C87F45298D9F6D38 (order_id), INDEX IDX_C87F45292989F1FD (invoice_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE invoice (id BINARY(16) NOT NULL, number VARCHAR(32) NOT NULL, issued_at DATETIME NOT NULL, currency VARCHAR(3) NOT NULL, total INT NOT NULL, tax_total INT NOT NULL, document JSON NOT NULL, pdf_path VARCHAR(255) NOT NULL, order_id BINARY(16) NOT NULL, UNIQUE INDEX UNIQ_9065174496901F54 (number), INDEX IDX_906517448D9F6D38 (order_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE legal_text (id BINARY(16) NOT NULL, type VARCHAR(30) NOT NULL, locale VARCHAR(5) NOT NULL, version INT NOT NULL, title VARCHAR(160) NOT NULL, content LONGTEXT NOT NULL, published_at DATETIME NOT NULL, created_by VARCHAR(180) DEFAULT NULL, UNIQUE INDEX uniq_legal_text_version (type, locale, version), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE number_sequence (name VARCHAR(30) NOT NULL, prefix VARCHAR(20) NOT NULL, next_value INT NOT NULL, padding SMALLINT NOT NULL, PRIMARY KEY (name)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE order_history (id BINARY(16) NOT NULL, type VARCHAR(20) NOT NULL, message VARCHAR(255) NOT NULL, parameters JSON NOT NULL, author VARCHAR(180) NOT NULL, internal TINYINT NOT NULL, created_at DATETIME NOT NULL, order_id BINARY(16) NOT NULL, INDEX IDX_D1C0D9008D9F6D38 (order_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE order_item (id BINARY(16) NOT NULL, product_id BINARY(16) DEFAULT NULL, variant_id BINARY(16) DEFAULT NULL, sku VARCHAR(64) NOT NULL, product_name VARCHAR(200) NOT NULL, variant_label VARCHAR(200) DEFAULT NULL, product_type VARCHAR(20) NOT NULL, quantity INT NOT NULL, unit_price INT NOT NULL, tax_rate INT NOT NULL, total INT NOT NULL, discount INT NOT NULL, weight_grams INT DEFAULT NULL, shipped_quantity INT NOT NULL, order_id BINARY(16) NOT NULL, INDEX IDX_52EA1F098D9F6D38 (order_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE payment (id BINARY(16) NOT NULL, state VARCHAR(20) NOT NULL, amount INT NOT NULL, refunded_amount INT NOT NULL, currency VARCHAR(3) NOT NULL, external_id VARCHAR(255) DEFAULT NULL, external_capture_id VARCHAR(255) DEFAULT NULL, details JSON NOT NULL, method_code VARCHAR(50) NOT NULL, gateway VARCHAR(30) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, order_id BINARY(16) NOT NULL, INDEX idx_payment_external (gateway, external_id), INDEX IDX_6D28840D8D9F6D38 (order_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE payment_method (id BINARY(16) NOT NULL, active TINYINT NOT NULL, position INT NOT NULL, code VARCHAR(50) NOT NULL, gateway VARCHAR(30) NOT NULL, UNIQUE INDEX UNIQ_7B61A1F677153098 (code), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE payment_webhook_event (id BINARY(16) NOT NULL, processed_at DATETIME DEFAULT NULL, gateway VARCHAR(30) NOT NULL, external_event_id VARCHAR(255) NOT NULL, type VARCHAR(100) NOT NULL, payload LONGTEXT NOT NULL, received_at DATETIME NOT NULL, UNIQUE INDEX uniq_webhook_event (gateway, external_event_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE product_file (id BINARY(16) NOT NULL, created_at DATETIME NOT NULL, path VARCHAR(255) NOT NULL, filename VARCHAR(255) NOT NULL, size INT NOT NULL, mime_type VARCHAR(100) NOT NULL, product_id BINARY(16) NOT NULL, INDEX IDX_17714B14584665A (product_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE shipment (id BINARY(16) NOT NULL, carrier VARCHAR(20) NOT NULL, tracking_number VARCHAR(100) DEFAULT NULL, tracking_url VARCHAR(255) DEFAULT NULL, items JSON NOT NULL, shipped_at DATETIME NOT NULL, order_id BINARY(16) NOT NULL, INDEX IDX_2CB20DC8D9F6D38 (order_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE shipping_method (id BINARY(16) NOT NULL, code VARCHAR(50) NOT NULL, carrier VARCHAR(20) NOT NULL, active TINYINT NOT NULL, position INT NOT NULL, tracking_url_template VARCHAR(255) DEFAULT NULL, free_shipping_threshold INT DEFAULT NULL, supports_packstation TINYINT NOT NULL, UNIQUE INDEX UNIQ_7503FF2F77153098 (code), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE shipping_method_translation (id INT AUTO_INCREMENT NOT NULL, locale VARCHAR(5) NOT NULL, name VARCHAR(100) NOT NULL, description VARCHAR(255) DEFAULT NULL, method_id BINARY(16) NOT NULL, UNIQUE INDEX uniq_shipping_method_translation_locale (method_id, locale), INDEX IDX_CB491D2B19883967 (method_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE shipping_rate (id BINARY(16) NOT NULL, basis VARCHAR(20) NOT NULL, up_to INT DEFAULT NULL, price INT NOT NULL, method_id BINARY(16) NOT NULL, zone_id BINARY(16) NOT NULL, INDEX IDX_4E50A93B19883967 (method_id), INDEX IDX_4E50A93B9F2C3FAB (zone_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE shipping_zone (id BINARY(16) NOT NULL, name VARCHAR(100) NOT NULL, countries JSON NOT NULL, position INT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE shop_order (id BINARY(16) NOT NULL, number VARCHAR(32) NOT NULL, state VARCHAR(20) NOT NULL, payment_state VARCHAR(20) NOT NULL, shipping_state VARCHAR(20) NOT NULL, currency VARCHAR(3) NOT NULL, locale VARCHAR(5) NOT NULL, email VARCHAR(180) NOT NULL, billing_address JSON NOT NULL, shipping_address JSON NOT NULL, subtotal INT NOT NULL, discount_total INT NOT NULL, coupon_code VARCHAR(40) DEFAULT NULL, shipping_total INT NOT NULL, total INT NOT NULL, tax_total INT NOT NULL, tax_breakdown JSON NOT NULL, shipping_method_code VARCHAR(50) NOT NULL, shipping_method_name VARCHAR(120) NOT NULL, payment_method_code VARCHAR(50) NOT NULL, payment_method_name VARCHAR(120) NOT NULL, customer_note LONGTEXT DEFAULT NULL, accepted_legal_texts JSON NOT NULL, digital_content_consent_at DATETIME DEFAULT NULL, small_business TINYINT NOT NULL, placed_at DATETIME NOT NULL, paid_at DATETIME DEFAULT NULL, cancelled_at DATETIME DEFAULT NULL, refunded_total INT NOT NULL, access_token VARCHAR(64) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, customer_id BINARY(16) DEFAULT NULL, UNIQUE INDEX UNIQ_323FC9CA96901F54 (number), UNIQUE INDEX UNIQ_323FC9CAB6A2DD68 (access_token), INDEX idx_order_state (state, payment_state, shipping_state), INDEX idx_order_placed (placed_at), INDEX idx_order_email (email), INDEX IDX_323FC9CA9395C3F3 (customer_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE stock_reservation (id BINARY(16) NOT NULL, quantity INT NOT NULL, committed INT NOT NULL, released INT NOT NULL, order_id BINARY(16) NOT NULL, created_at DATETIME NOT NULL, stock_item_id BINARY(16) NOT NULL, INDEX idx_stock_reservation_order (order_id), INDEX IDX_9D06EF61BC942FD (stock_item_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('ALTER TABLE cart ADD CONSTRAINT FK_BA388B79395C3F3 FOREIGN KEY (customer_id) REFERENCES customer (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE cart_item ADD CONSTRAINT FK_F0FE25271AD5CDBF FOREIGN KEY (cart_id) REFERENCES cart (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE cart_item ADD CONSTRAINT FK_F0FE25273B69A9AF FOREIGN KEY (variant_id) REFERENCES product_variant (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE coupon_redemption ADD CONSTRAINT FK_4DC2052266C5951B FOREIGN KEY (coupon_id) REFERENCES coupon (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE credit_note ADD CONSTRAINT FK_C87F45298D9F6D38 FOREIGN KEY (order_id) REFERENCES shop_order (id)');
        $this->addSql('ALTER TABLE credit_note ADD CONSTRAINT FK_C87F45292989F1FD FOREIGN KEY (invoice_id) REFERENCES invoice (id)');
        $this->addSql('ALTER TABLE invoice ADD CONSTRAINT FK_906517448D9F6D38 FOREIGN KEY (order_id) REFERENCES shop_order (id)');
        $this->addSql('ALTER TABLE order_history ADD CONSTRAINT FK_D1C0D9008D9F6D38 FOREIGN KEY (order_id) REFERENCES shop_order (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE order_item ADD CONSTRAINT FK_52EA1F098D9F6D38 FOREIGN KEY (order_id) REFERENCES shop_order (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE payment ADD CONSTRAINT FK_6D28840D8D9F6D38 FOREIGN KEY (order_id) REFERENCES shop_order (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE product_file ADD CONSTRAINT FK_17714B14584665A FOREIGN KEY (product_id) REFERENCES product (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE shipment ADD CONSTRAINT FK_2CB20DC8D9F6D38 FOREIGN KEY (order_id) REFERENCES shop_order (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE shipping_method_translation ADD CONSTRAINT FK_CB491D2B19883967 FOREIGN KEY (method_id) REFERENCES shipping_method (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE shipping_rate ADD CONSTRAINT FK_4E50A93B19883967 FOREIGN KEY (method_id) REFERENCES shipping_method (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE shipping_rate ADD CONSTRAINT FK_4E50A93B9F2C3FAB FOREIGN KEY (zone_id) REFERENCES shipping_zone (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE shop_order ADD CONSTRAINT FK_323FC9CA9395C3F3 FOREIGN KEY (customer_id) REFERENCES customer (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE stock_reservation ADD CONSTRAINT FK_9D06EF61BC942FD FOREIGN KEY (stock_item_id) REFERENCES stock_item (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE product_variant ADD base_unit VARCHAR(5) DEFAULT NULL, ADD content_milli INT DEFAULT NULL');
        $this->addSql('ALTER TABLE shop_settings ADD minimum_order_value INT DEFAULT NULL, ADD unpaid_order_cancel_days SMALLINT DEFAULT 7 NOT NULL, ADD bank_account_holder VARCHAR(120) DEFAULT NULL, ADD iban VARCHAR(34) DEFAULT NULL, ADD bic VARCHAR(11) DEFAULT NULL, ADD bank_name VARCHAR(120) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE cart DROP FOREIGN KEY FK_BA388B79395C3F3');
        $this->addSql('ALTER TABLE cart_item DROP FOREIGN KEY FK_F0FE25271AD5CDBF');
        $this->addSql('ALTER TABLE cart_item DROP FOREIGN KEY FK_F0FE25273B69A9AF');
        $this->addSql('ALTER TABLE coupon_redemption DROP FOREIGN KEY FK_4DC2052266C5951B');
        $this->addSql('ALTER TABLE credit_note DROP FOREIGN KEY FK_C87F45298D9F6D38');
        $this->addSql('ALTER TABLE credit_note DROP FOREIGN KEY FK_C87F45292989F1FD');
        $this->addSql('ALTER TABLE invoice DROP FOREIGN KEY FK_906517448D9F6D38');
        $this->addSql('ALTER TABLE order_history DROP FOREIGN KEY FK_D1C0D9008D9F6D38');
        $this->addSql('ALTER TABLE order_item DROP FOREIGN KEY FK_52EA1F098D9F6D38');
        $this->addSql('ALTER TABLE payment DROP FOREIGN KEY FK_6D28840D8D9F6D38');
        $this->addSql('ALTER TABLE product_file DROP FOREIGN KEY FK_17714B14584665A');
        $this->addSql('ALTER TABLE shipment DROP FOREIGN KEY FK_2CB20DC8D9F6D38');
        $this->addSql('ALTER TABLE shipping_method_translation DROP FOREIGN KEY FK_CB491D2B19883967');
        $this->addSql('ALTER TABLE shipping_rate DROP FOREIGN KEY FK_4E50A93B19883967');
        $this->addSql('ALTER TABLE shipping_rate DROP FOREIGN KEY FK_4E50A93B9F2C3FAB');
        $this->addSql('ALTER TABLE shop_order DROP FOREIGN KEY FK_323FC9CA9395C3F3');
        $this->addSql('ALTER TABLE stock_reservation DROP FOREIGN KEY FK_9D06EF61BC942FD');
        $this->addSql('DROP TABLE cart');
        $this->addSql('DROP TABLE cart_item');
        $this->addSql('DROP TABLE coupon');
        $this->addSql('DROP TABLE coupon_redemption');
        $this->addSql('DROP TABLE credit_note');
        $this->addSql('DROP TABLE invoice');
        $this->addSql('DROP TABLE legal_text');
        $this->addSql('DROP TABLE number_sequence');
        $this->addSql('DROP TABLE order_history');
        $this->addSql('DROP TABLE order_item');
        $this->addSql('DROP TABLE payment');
        $this->addSql('DROP TABLE payment_method');
        $this->addSql('DROP TABLE payment_webhook_event');
        $this->addSql('DROP TABLE product_file');
        $this->addSql('DROP TABLE shipment');
        $this->addSql('DROP TABLE shipping_method');
        $this->addSql('DROP TABLE shipping_method_translation');
        $this->addSql('DROP TABLE shipping_rate');
        $this->addSql('DROP TABLE shipping_zone');
        $this->addSql('DROP TABLE shop_order');
        $this->addSql('DROP TABLE stock_reservation');
        $this->addSql('ALTER TABLE product_variant DROP base_unit, DROP content_milli');
        $this->addSql('ALTER TABLE shop_settings DROP minimum_order_value, DROP unpaid_order_cancel_days, DROP bank_account_holder, DROP iban, DROP bic, DROP bank_name');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
