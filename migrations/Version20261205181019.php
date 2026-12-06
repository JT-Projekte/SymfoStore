<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261205181019 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Phase 3: withdrawals/returns, SEO redirects, 404 log, slug history, meta templates';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE order_return (id BINARY(16) NOT NULL, state VARCHAR(20) NOT NULL, merchant_note LONGTEXT DEFAULT NULL, updated_at DATETIME DEFAULT NULL, type VARCHAR(20) NOT NULL, items JSON NOT NULL, reason LONGTEXT DEFAULT NULL, channel VARCHAR(20) NOT NULL, requested_at DATETIME NOT NULL, order_id BINARY(16) NOT NULL, INDEX idx_order_return_state (state), INDEX IDX_64112FDA8D9F6D38 (order_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE seo_not_found (id BINARY(16) NOT NULL, path VARCHAR(500) NOT NULL, path_hash VARCHAR(40) NOT NULL, hits INT NOT NULL, last_referer VARCHAR(500) DEFAULT NULL, first_seen_at DATETIME NOT NULL, last_seen_at DATETIME NOT NULL, UNIQUE INDEX uniq_seo_not_found_hash (path_hash), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE seo_redirect (id BINARY(16) NOT NULL, hits INT NOT NULL, last_hit_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, from_path VARCHAR(500) NOT NULL, to_path VARCHAR(500) NOT NULL, status_code SMALLINT NOT NULL, UNIQUE INDEX UNIQ_22AB3F097EC256EC (from_path), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE seo_slug_history (id BINARY(16) NOT NULL, type VARCHAR(20) NOT NULL, locale VARCHAR(5) NOT NULL, slug VARCHAR(220) NOT NULL, entity_id BINARY(16) NOT NULL, changed_at DATETIME NOT NULL, UNIQUE INDEX uniq_slug_history (type, locale, slug), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('ALTER TABLE order_return ADD CONSTRAINT FK_64112FDA8D9F6D38 FOREIGN KEY (order_id) REFERENCES shop_order (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE order_item ADD withdrawal_excluded TINYINT DEFAULT 0 NOT NULL');
        $this->addSql('ALTER TABLE product ADD withdrawal_excluded TINYINT DEFAULT 0 NOT NULL');
        $this->addSql('ALTER TABLE shop_settings ADD product_title_template VARCHAR(160) DEFAULT \'{name} kaufen | {shop}\' NOT NULL, ADD product_description_template VARCHAR(320) DEFAULT \'{name} jetzt bei {shop} bestellen. {short}\' NOT NULL, ADD category_title_template VARCHAR(160) DEFAULT \'{name} | {shop}\' NOT NULL, ADD robots_txt LONGTEXT DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE order_return DROP FOREIGN KEY FK_64112FDA8D9F6D38');
        $this->addSql('DROP TABLE order_return');
        $this->addSql('DROP TABLE seo_not_found');
        $this->addSql('DROP TABLE seo_redirect');
        $this->addSql('DROP TABLE seo_slug_history');
        $this->addSql('ALTER TABLE order_item DROP withdrawal_excluded');
        $this->addSql('ALTER TABLE product DROP withdrawal_excluded');
        $this->addSql('ALTER TABLE shop_settings DROP product_title_template, DROP product_description_template, DROP category_title_template, DROP robots_txt');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
