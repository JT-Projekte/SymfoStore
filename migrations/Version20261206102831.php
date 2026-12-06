<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261206102831 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Phase 4: blog, content pages, text overrides';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE content_page (id BINARY(16) NOT NULL, type VARCHAR(10) NOT NULL, locale VARCHAR(5) NOT NULL, title VARCHAR(160) NOT NULL, slug VARCHAR(160) NOT NULL, excerpt LONGTEXT DEFAULT NULL, content LONGTEXT NOT NULL, meta_title VARCHAR(160) DEFAULT NULL, meta_description VARCHAR(320) DEFAULT NULL, active TINYINT NOT NULL, published_at DATETIME NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, image_id BINARY(16) DEFAULT NULL, INDEX idx_page_published (type, locale, active, published_at), UNIQUE INDEX uniq_page_slug (type, locale, slug), INDEX IDX_D9685BE53DA5256D (image_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE translation_override (id BINARY(16) NOT NULL, locale VARCHAR(5) NOT NULL, translation_key VARCHAR(190) NOT NULL, message LONGTEXT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, UNIQUE INDEX uniq_translation_override (locale, translation_key), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('ALTER TABLE content_page ADD CONSTRAINT FK_D9685BE53DA5256D FOREIGN KEY (image_id) REFERENCES media (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE content_page DROP FOREIGN KEY FK_D9685BE53DA5256D');
        $this->addSql('DROP TABLE content_page');
        $this->addSql('DROP TABLE translation_override');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
