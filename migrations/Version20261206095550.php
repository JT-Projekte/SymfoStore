<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261206095550 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Phase 4: delivery times, cross-selling, wishlist, back-in-stock notifications, reviews';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE product_cross_selling (product_id BINARY(16) NOT NULL, related_product_id BINARY(16) NOT NULL, INDEX IDX_F28E75414584665A (product_id), INDEX IDX_F28E7541CF496EEA (related_product_id), PRIMARY KEY (product_id, related_product_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE product_review (id BINARY(16) NOT NULL, status VARCHAR(10) NOT NULL, reply LONGTEXT DEFAULT NULL, order_item_id BINARY(16) NOT NULL, rating SMALLINT NOT NULL, title VARCHAR(120) DEFAULT NULL, body LONGTEXT NOT NULL, author_name VARCHAR(80) NOT NULL, locale VARCHAR(5) NOT NULL, created_at DATETIME NOT NULL, product_id BINARY(16) NOT NULL, customer_id BINARY(16) DEFAULT NULL, INDEX idx_review_product_status (product_id, status), UNIQUE INDEX uniq_review_order_item (order_item_id), INDEX IDX_1B3FC0624584665A (product_id), INDEX IDX_1B3FC0629395C3F3 (customer_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE stock_notification (id BINARY(16) NOT NULL, token VARCHAR(64) NOT NULL, confirmed_at DATETIME DEFAULT NULL, variant_id BINARY(16) NOT NULL, email VARCHAR(180) NOT NULL, locale VARCHAR(5) NOT NULL, created_at DATETIME NOT NULL, INDEX idx_stock_notification_token (token), UNIQUE INDEX uniq_stock_notification (variant_id, email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE wishlist_item (id BINARY(16) NOT NULL, created_at DATETIME NOT NULL, customer_id BINARY(16) NOT NULL, product_id BINARY(16) NOT NULL, UNIQUE INDEX uniq_wishlist_item (customer_id, product_id), INDEX IDX_6424F4E89395C3F3 (customer_id), INDEX IDX_6424F4E84584665A (product_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('ALTER TABLE product_cross_selling ADD CONSTRAINT FK_F28E75414584665A FOREIGN KEY (product_id) REFERENCES product (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE product_cross_selling ADD CONSTRAINT FK_F28E7541CF496EEA FOREIGN KEY (related_product_id) REFERENCES product (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE product_review ADD CONSTRAINT FK_1B3FC0624584665A FOREIGN KEY (product_id) REFERENCES product (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE product_review ADD CONSTRAINT FK_1B3FC0629395C3F3 FOREIGN KEY (customer_id) REFERENCES customer (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE wishlist_item ADD CONSTRAINT FK_6424F4E89395C3F3 FOREIGN KEY (customer_id) REFERENCES customer (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE wishlist_item ADD CONSTRAINT FK_6424F4E84584665A FOREIGN KEY (product_id) REFERENCES product (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE product ADD delivery_days_min SMALLINT DEFAULT NULL, ADD delivery_days_max SMALLINT DEFAULT NULL');
        $this->addSql('ALTER TABLE shop_settings ADD delivery_days_min SMALLINT DEFAULT 1 NOT NULL, ADD delivery_days_max SMALLINT DEFAULT 3 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE product_cross_selling DROP FOREIGN KEY FK_F28E75414584665A');
        $this->addSql('ALTER TABLE product_cross_selling DROP FOREIGN KEY FK_F28E7541CF496EEA');
        $this->addSql('ALTER TABLE product_review DROP FOREIGN KEY FK_1B3FC0624584665A');
        $this->addSql('ALTER TABLE product_review DROP FOREIGN KEY FK_1B3FC0629395C3F3');
        $this->addSql('ALTER TABLE wishlist_item DROP FOREIGN KEY FK_6424F4E89395C3F3');
        $this->addSql('ALTER TABLE wishlist_item DROP FOREIGN KEY FK_6424F4E84584665A');
        $this->addSql('DROP TABLE product_cross_selling');
        $this->addSql('DROP TABLE product_review');
        $this->addSql('DROP TABLE stock_notification');
        $this->addSql('DROP TABLE wishlist_item');
        $this->addSql('ALTER TABLE product DROP delivery_days_min, DROP delivery_days_max');
        $this->addSql('ALTER TABLE shop_settings DROP delivery_days_min, DROP delivery_days_max');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
