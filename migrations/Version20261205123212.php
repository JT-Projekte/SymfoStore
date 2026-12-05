<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261205123212 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE admin_user (id BINARY(16) NOT NULL, email VARCHAR(180) NOT NULL, name VARCHAR(120) NOT NULL, password VARCHAR(255) NOT NULL, roles JSON NOT NULL, active TINYINT NOT NULL, locale VARCHAR(5) NOT NULL, totp_secret VARCHAR(255) DEFAULT NULL, totp_confirmed_at DATETIME DEFAULT NULL, last_login_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_AD8A54A9E7927C74 (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE category (id BINARY(16) NOT NULL, position INT NOT NULL, active TINYINT NOT NULL, show_in_navigation TINYINT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, parent_id BINARY(16) DEFAULT NULL, image_id BINARY(16) DEFAULT NULL, INDEX idx_category_position (position), INDEX IDX_64C19C1727ACA70 (parent_id), INDEX IDX_64C19C13DA5256D (image_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE category_closure (depth SMALLINT NOT NULL, ancestor_id BINARY(16) NOT NULL, descendant_id BINARY(16) NOT NULL, INDEX idx_category_closure_descendant (descendant_id), INDEX IDX_8FDFCDAFC671CEA1 (ancestor_id), PRIMARY KEY (ancestor_id, descendant_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE category_translation (id INT AUTO_INCREMENT NOT NULL, locale VARCHAR(5) NOT NULL, name VARCHAR(160) NOT NULL, slug VARCHAR(180) NOT NULL, description LONGTEXT DEFAULT NULL, meta_title VARCHAR(160) DEFAULT NULL, meta_description VARCHAR(320) DEFAULT NULL, category_id BINARY(16) NOT NULL, UNIQUE INDEX uniq_category_translation_locale (category_id, locale), UNIQUE INDEX uniq_category_translation_slug (locale, slug), INDEX IDX_3F2070412469DE2 (category_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE customer (id BINARY(16) NOT NULL, email VARCHAR(180) NOT NULL, password VARCHAR(255) NOT NULL, salutation VARCHAR(20) DEFAULT NULL, first_name VARCHAR(100) NOT NULL, last_name VARCHAR(100) NOT NULL, locale VARCHAR(5) NOT NULL, verified_at DATETIME DEFAULT NULL, newsletter_opt_in TINYINT NOT NULL, newsletter_opt_in_at DATETIME DEFAULT NULL, newsletter_opt_in_ip VARCHAR(45) DEFAULT NULL, last_login_at DATETIME DEFAULT NULL, deletion_requested_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, deleted_at DATETIME DEFAULT NULL, group_id BINARY(16) DEFAULT NULL, UNIQUE INDEX uniq_customer_email (email), INDEX IDX_81398E09FE54D947 (group_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE customer_address (id BINARY(16) NOT NULL, company VARCHAR(100) DEFAULT NULL, first_name VARCHAR(100) NOT NULL, last_name VARCHAR(100) NOT NULL, street VARCHAR(150) NOT NULL, addition VARCHAR(100) DEFAULT NULL, postal_code VARCHAR(20) NOT NULL, city VARCHAR(100) NOT NULL, country_code VARCHAR(2) NOT NULL, phone VARCHAR(50) DEFAULT NULL, default_billing TINYINT NOT NULL, default_shipping TINYINT NOT NULL, customer_id BINARY(16) NOT NULL, INDEX IDX_1193CB3F9395C3F3 (customer_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE customer_group (id BINARY(16) NOT NULL, code VARCHAR(50) NOT NULL, name VARCHAR(120) NOT NULL, display_net_prices TINYINT NOT NULL, UNIQUE INDEX UNIQ_A3F531FE77153098 (code), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE customer_reset_password_request (id INT AUTO_INCREMENT NOT NULL, selector VARCHAR(20) NOT NULL, hashed_token VARCHAR(100) NOT NULL, requested_at DATETIME NOT NULL, expires_at DATETIME NOT NULL, user_id BINARY(16) NOT NULL, INDEX IDX_D8F8F7D1A76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE manufacturer (id BINARY(16) NOT NULL, name VARCHAR(120) NOT NULL, slug VARCHAR(140) NOT NULL, website VARCHAR(255) DEFAULT NULL, active TINYINT NOT NULL, logo_id BINARY(16) DEFAULT NULL, UNIQUE INDEX UNIQ_3D0AE6DC989D9B62 (slug), INDEX IDX_3D0AE6DCF98F144A (logo_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE media (id BINARY(16) NOT NULL, path VARCHAR(255) NOT NULL, original_filename VARCHAR(255) NOT NULL, mime_type VARCHAR(100) NOT NULL, size INT NOT NULL, width INT DEFAULT NULL, height INT DEFAULT NULL, alt VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_6A2CA10CB548B0F (path), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE price (id BINARY(16) NOT NULL, min_quantity INT NOT NULL, compare_at_amount INT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, price_amount INT NOT NULL, price_currency VARCHAR(3) NOT NULL, variant_id BINARY(16) NOT NULL, customer_group_id BINARY(16) DEFAULT NULL, UNIQUE INDEX uniq_price_variant_group_qty (variant_id, customer_group_id, min_quantity), INDEX IDX_CAC822D93B69A9AF (variant_id), INDEX IDX_CAC822D9D2919A68 (customer_group_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE price_history (id BINARY(16) NOT NULL, valid_from DATETIME NOT NULL, price_amount INT NOT NULL, price_currency VARCHAR(3) NOT NULL, variant_id BINARY(16) NOT NULL, INDEX idx_price_history_variant_valid (variant_id, valid_from), INDEX IDX_4C9CB8173B69A9AF (variant_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE product (id BINARY(16) NOT NULL, type VARCHAR(20) NOT NULL, active TINYINT NOT NULL, featured TINYINT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, deleted_at DATETIME DEFAULT NULL, tax_class_id BINARY(16) NOT NULL, manufacturer_id BINARY(16) DEFAULT NULL, main_category_id BINARY(16) DEFAULT NULL, INDEX idx_product_active (active, deleted_at), INDEX IDX_D34A04ADA94AAAE (tax_class_id), INDEX IDX_D34A04ADA23B42D (manufacturer_id), INDEX IDX_D34A04ADC6C55574 (main_category_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE product_category (product_id BINARY(16) NOT NULL, category_id BINARY(16) NOT NULL, INDEX IDX_CDFC73564584665A (product_id), INDEX IDX_CDFC735612469DE2 (category_id), PRIMARY KEY (product_id, category_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE product_property_value (product_id BINARY(16) NOT NULL, property_value_id BINARY(16) NOT NULL, INDEX IDX_880DE7154584665A (product_id), INDEX IDX_880DE715A7A78FE6 (property_value_id), PRIMARY KEY (product_id, property_value_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE product_media (id BINARY(16) NOT NULL, position INT NOT NULL, product_id BINARY(16) NOT NULL, media_id BINARY(16) NOT NULL, INDEX IDX_CB70DA504584665A (product_id), INDEX IDX_CB70DA50EA9FDD75 (media_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE product_translation (id INT AUTO_INCREMENT NOT NULL, locale VARCHAR(5) NOT NULL, name VARCHAR(200) NOT NULL, slug VARCHAR(220) NOT NULL, short_description LONGTEXT DEFAULT NULL, description LONGTEXT DEFAULT NULL, meta_title VARCHAR(160) DEFAULT NULL, meta_description VARCHAR(320) DEFAULT NULL, product_id BINARY(16) NOT NULL, FULLTEXT INDEX ft_product_translation_search (name, short_description, description), UNIQUE INDEX uniq_product_translation_locale (product_id, locale), UNIQUE INDEX uniq_product_translation_slug (locale, slug), INDEX IDX_1846DB704584665A (product_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE product_variant (id BINARY(16) NOT NULL, sku VARCHAR(64) NOT NULL, ean VARCHAR(14) DEFAULT NULL, weight_grams INT DEFAULT NULL, length_mm INT DEFAULT NULL, width_mm INT DEFAULT NULL, height_mm INT DEFAULT NULL, position INT NOT NULL, active TINYINT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, product_id BINARY(16) NOT NULL, image_id BINARY(16) DEFAULT NULL, UNIQUE INDEX UNIQ_209AA41DF9038C4 (sku), INDEX IDX_209AA41D4584665A (product_id), INDEX IDX_209AA41D3DA5256D (image_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE product_variant_option (product_variant_id BINARY(16) NOT NULL, property_value_id BINARY(16) NOT NULL, INDEX IDX_1CB5D94AA80EF684 (product_variant_id), INDEX IDX_1CB5D94AA7A78FE6 (property_value_id), PRIMARY KEY (product_variant_id, property_value_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE property (id BINARY(16) NOT NULL, code VARCHAR(60) NOT NULL, type VARCHAR(10) NOT NULL, filterable TINYINT NOT NULL, variant_option TINYINT NOT NULL, position INT NOT NULL, UNIQUE INDEX UNIQ_8BF21CDE77153098 (code), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE property_translation (id INT AUTO_INCREMENT NOT NULL, locale VARCHAR(5) NOT NULL, name VARCHAR(100) NOT NULL, property_id BINARY(16) NOT NULL, UNIQUE INDEX uniq_property_translation_locale (property_id, locale), INDEX IDX_B0C8559549213EC (property_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE property_value (id BINARY(16) NOT NULL, color_hex VARCHAR(7) DEFAULT NULL, position INT NOT NULL, property_id BINARY(16) NOT NULL, INDEX IDX_DB649939549213EC (property_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE property_value_translation (id INT AUTO_INCREMENT NOT NULL, locale VARCHAR(5) NOT NULL, value VARCHAR(100) NOT NULL, property_value_id BINARY(16) NOT NULL, UNIQUE INDEX uniq_property_value_translation_locale (property_value_id, locale), INDEX IDX_8F504F3BA7A78FE6 (property_value_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE shop_settings (id SMALLINT NOT NULL, shop_name VARCHAR(120) NOT NULL, company_name VARCHAR(160) NOT NULL, street VARCHAR(160) NOT NULL, postal_code VARCHAR(20) NOT NULL, city VARCHAR(100) NOT NULL, country_code VARCHAR(2) NOT NULL, contact_email VARCHAR(180) NOT NULL, phone VARCHAR(50) DEFAULT NULL, vat_id VARCHAR(30) DEFAULT NULL, tax_number VARCHAR(30) DEFAULT NULL, managing_director VARCHAR(160) DEFAULT NULL, register_court VARCHAR(120) DEFAULT NULL, register_number VARCHAR(50) DEFAULT NULL, small_business TINYINT NOT NULL, currency VARCHAR(3) NOT NULL, default_locale VARCHAR(5) NOT NULL, enabled_locales JSON NOT NULL, logo_path VARCHAR(255) DEFAULT NULL, mail_sender_name VARCHAR(120) NOT NULL, mail_sender_address VARCHAR(180) NOT NULL, lucid_number VARCHAR(40) DEFAULT NULL, display_gross_prices TINYINT NOT NULL, products_per_page SMALLINT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE stock_item (id BINARY(16) NOT NULL, on_hand INT NOT NULL, reserved INT NOT NULL, tracked TINYINT NOT NULL, low_stock_threshold INT NOT NULL, version INT DEFAULT 1 NOT NULL, variant_id BINARY(16) NOT NULL, UNIQUE INDEX UNIQ_6017DDA3B69A9AF (variant_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE tax_class (id BINARY(16) NOT NULL, code VARCHAR(40) NOT NULL, name VARCHAR(100) NOT NULL, is_default TINYINT NOT NULL, UNIQUE INDEX UNIQ_5E31ECBE77153098 (code), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE tax_rate (id BINARY(16) NOT NULL, country_code VARCHAR(2) NOT NULL, rate_basis_points INT NOT NULL, tax_class_id BINARY(16) NOT NULL, UNIQUE INDEX uniq_tax_rate_class_country (tax_class_id, country_code), INDEX IDX_C36330C1A94AAAE (tax_class_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, delivered_at DATETIME DEFAULT NULL, INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 (queue_name, available_at, delivered_at, id), PRIMARY KEY (id))');
        $this->addSql('ALTER TABLE category ADD CONSTRAINT FK_64C19C1727ACA70 FOREIGN KEY (parent_id) REFERENCES category (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE category ADD CONSTRAINT FK_64C19C13DA5256D FOREIGN KEY (image_id) REFERENCES media (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE category_closure ADD CONSTRAINT FK_8FDFCDAFC671CEA1 FOREIGN KEY (ancestor_id) REFERENCES category (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE category_closure ADD CONSTRAINT FK_8FDFCDAF1844467D FOREIGN KEY (descendant_id) REFERENCES category (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE category_translation ADD CONSTRAINT FK_3F2070412469DE2 FOREIGN KEY (category_id) REFERENCES category (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE customer ADD CONSTRAINT FK_81398E09FE54D947 FOREIGN KEY (group_id) REFERENCES customer_group (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE customer_address ADD CONSTRAINT FK_1193CB3F9395C3F3 FOREIGN KEY (customer_id) REFERENCES customer (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE customer_reset_password_request ADD CONSTRAINT FK_D8F8F7D1A76ED395 FOREIGN KEY (user_id) REFERENCES customer (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE manufacturer ADD CONSTRAINT FK_3D0AE6DCF98F144A FOREIGN KEY (logo_id) REFERENCES media (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE price ADD CONSTRAINT FK_CAC822D93B69A9AF FOREIGN KEY (variant_id) REFERENCES product_variant (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE price ADD CONSTRAINT FK_CAC822D9D2919A68 FOREIGN KEY (customer_group_id) REFERENCES customer_group (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE price_history ADD CONSTRAINT FK_4C9CB8173B69A9AF FOREIGN KEY (variant_id) REFERENCES product_variant (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE product ADD CONSTRAINT FK_D34A04ADA94AAAE FOREIGN KEY (tax_class_id) REFERENCES tax_class (id)');
        $this->addSql('ALTER TABLE product ADD CONSTRAINT FK_D34A04ADA23B42D FOREIGN KEY (manufacturer_id) REFERENCES manufacturer (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE product ADD CONSTRAINT FK_D34A04ADC6C55574 FOREIGN KEY (main_category_id) REFERENCES category (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE product_category ADD CONSTRAINT FK_CDFC73564584665A FOREIGN KEY (product_id) REFERENCES product (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE product_category ADD CONSTRAINT FK_CDFC735612469DE2 FOREIGN KEY (category_id) REFERENCES category (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE product_property_value ADD CONSTRAINT FK_880DE7154584665A FOREIGN KEY (product_id) REFERENCES product (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE product_property_value ADD CONSTRAINT FK_880DE715A7A78FE6 FOREIGN KEY (property_value_id) REFERENCES property_value (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE product_media ADD CONSTRAINT FK_CB70DA504584665A FOREIGN KEY (product_id) REFERENCES product (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE product_media ADD CONSTRAINT FK_CB70DA50EA9FDD75 FOREIGN KEY (media_id) REFERENCES media (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE product_translation ADD CONSTRAINT FK_1846DB704584665A FOREIGN KEY (product_id) REFERENCES product (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE product_variant ADD CONSTRAINT FK_209AA41D4584665A FOREIGN KEY (product_id) REFERENCES product (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE product_variant ADD CONSTRAINT FK_209AA41D3DA5256D FOREIGN KEY (image_id) REFERENCES media (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE product_variant_option ADD CONSTRAINT FK_1CB5D94AA80EF684 FOREIGN KEY (product_variant_id) REFERENCES product_variant (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE product_variant_option ADD CONSTRAINT FK_1CB5D94AA7A78FE6 FOREIGN KEY (property_value_id) REFERENCES property_value (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE property_translation ADD CONSTRAINT FK_B0C8559549213EC FOREIGN KEY (property_id) REFERENCES property (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE property_value ADD CONSTRAINT FK_DB649939549213EC FOREIGN KEY (property_id) REFERENCES property (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE property_value_translation ADD CONSTRAINT FK_8F504F3BA7A78FE6 FOREIGN KEY (property_value_id) REFERENCES property_value (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE stock_item ADD CONSTRAINT FK_6017DDA3B69A9AF FOREIGN KEY (variant_id) REFERENCES product_variant (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE tax_rate ADD CONSTRAINT FK_C36330C1A94AAAE FOREIGN KEY (tax_class_id) REFERENCES tax_class (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE category DROP FOREIGN KEY FK_64C19C1727ACA70');
        $this->addSql('ALTER TABLE category DROP FOREIGN KEY FK_64C19C13DA5256D');
        $this->addSql('ALTER TABLE category_closure DROP FOREIGN KEY FK_8FDFCDAFC671CEA1');
        $this->addSql('ALTER TABLE category_closure DROP FOREIGN KEY FK_8FDFCDAF1844467D');
        $this->addSql('ALTER TABLE category_translation DROP FOREIGN KEY FK_3F2070412469DE2');
        $this->addSql('ALTER TABLE customer DROP FOREIGN KEY FK_81398E09FE54D947');
        $this->addSql('ALTER TABLE customer_address DROP FOREIGN KEY FK_1193CB3F9395C3F3');
        $this->addSql('ALTER TABLE customer_reset_password_request DROP FOREIGN KEY FK_D8F8F7D1A76ED395');
        $this->addSql('ALTER TABLE manufacturer DROP FOREIGN KEY FK_3D0AE6DCF98F144A');
        $this->addSql('ALTER TABLE price DROP FOREIGN KEY FK_CAC822D93B69A9AF');
        $this->addSql('ALTER TABLE price DROP FOREIGN KEY FK_CAC822D9D2919A68');
        $this->addSql('ALTER TABLE price_history DROP FOREIGN KEY FK_4C9CB8173B69A9AF');
        $this->addSql('ALTER TABLE product DROP FOREIGN KEY FK_D34A04ADA94AAAE');
        $this->addSql('ALTER TABLE product DROP FOREIGN KEY FK_D34A04ADA23B42D');
        $this->addSql('ALTER TABLE product DROP FOREIGN KEY FK_D34A04ADC6C55574');
        $this->addSql('ALTER TABLE product_category DROP FOREIGN KEY FK_CDFC73564584665A');
        $this->addSql('ALTER TABLE product_category DROP FOREIGN KEY FK_CDFC735612469DE2');
        $this->addSql('ALTER TABLE product_property_value DROP FOREIGN KEY FK_880DE7154584665A');
        $this->addSql('ALTER TABLE product_property_value DROP FOREIGN KEY FK_880DE715A7A78FE6');
        $this->addSql('ALTER TABLE product_media DROP FOREIGN KEY FK_CB70DA504584665A');
        $this->addSql('ALTER TABLE product_media DROP FOREIGN KEY FK_CB70DA50EA9FDD75');
        $this->addSql('ALTER TABLE product_translation DROP FOREIGN KEY FK_1846DB704584665A');
        $this->addSql('ALTER TABLE product_variant DROP FOREIGN KEY FK_209AA41D4584665A');
        $this->addSql('ALTER TABLE product_variant DROP FOREIGN KEY FK_209AA41D3DA5256D');
        $this->addSql('ALTER TABLE product_variant_option DROP FOREIGN KEY FK_1CB5D94AA80EF684');
        $this->addSql('ALTER TABLE product_variant_option DROP FOREIGN KEY FK_1CB5D94AA7A78FE6');
        $this->addSql('ALTER TABLE property_translation DROP FOREIGN KEY FK_B0C8559549213EC');
        $this->addSql('ALTER TABLE property_value DROP FOREIGN KEY FK_DB649939549213EC');
        $this->addSql('ALTER TABLE property_value_translation DROP FOREIGN KEY FK_8F504F3BA7A78FE6');
        $this->addSql('ALTER TABLE stock_item DROP FOREIGN KEY FK_6017DDA3B69A9AF');
        $this->addSql('ALTER TABLE tax_rate DROP FOREIGN KEY FK_C36330C1A94AAAE');
        $this->addSql('DROP TABLE admin_user');
        $this->addSql('DROP TABLE category');
        $this->addSql('DROP TABLE category_closure');
        $this->addSql('DROP TABLE category_translation');
        $this->addSql('DROP TABLE customer');
        $this->addSql('DROP TABLE customer_address');
        $this->addSql('DROP TABLE customer_group');
        $this->addSql('DROP TABLE customer_reset_password_request');
        $this->addSql('DROP TABLE manufacturer');
        $this->addSql('DROP TABLE media');
        $this->addSql('DROP TABLE price');
        $this->addSql('DROP TABLE price_history');
        $this->addSql('DROP TABLE product');
        $this->addSql('DROP TABLE product_category');
        $this->addSql('DROP TABLE product_property_value');
        $this->addSql('DROP TABLE product_media');
        $this->addSql('DROP TABLE product_translation');
        $this->addSql('DROP TABLE product_variant');
        $this->addSql('DROP TABLE product_variant_option');
        $this->addSql('DROP TABLE property');
        $this->addSql('DROP TABLE property_translation');
        $this->addSql('DROP TABLE property_value');
        $this->addSql('DROP TABLE property_value_translation');
        $this->addSql('DROP TABLE shop_settings');
        $this->addSql('DROP TABLE stock_item');
        $this->addSql('DROP TABLE tax_class');
        $this->addSql('DROP TABLE tax_rate');
        $this->addSql('DROP TABLE messenger_messages');
    }
}
