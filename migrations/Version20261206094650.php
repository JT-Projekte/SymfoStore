<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261206094650 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Phase 4: license keys, download limits';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE license_key (id BINARY(16) NOT NULL, order_item_id BINARY(16) DEFAULT NULL, assigned_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, product_id BINARY(16) NOT NULL, code VARCHAR(255) NOT NULL, INDEX idx_license_key_free (product_id, order_item_id), UNIQUE INDEX uniq_license_key (product_id, code), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('ALTER TABLE order_item ADD download_count SMALLINT DEFAULT 0 NOT NULL');
        $this->addSql('ALTER TABLE shop_settings ADD download_limit SMALLINT DEFAULT 10 NOT NULL, ADD download_link_days SMALLINT DEFAULT 30 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE license_key');
        $this->addSql('ALTER TABLE order_item DROP download_count');
        $this->addSql('ALTER TABLE shop_settings DROP download_limit, DROP download_link_days');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
