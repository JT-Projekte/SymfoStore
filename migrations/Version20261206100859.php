<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261206100859 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Phase 4: newsletter subscribers with consent record';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE newsletter_subscriber (id BINARY(16) NOT NULL, status VARCHAR(14) NOT NULL, token VARCHAR(64) NOT NULL, confirmed_at DATETIME DEFAULT NULL, unsubscribed_at DATETIME DEFAULT NULL, confirmation_ip VARCHAR(45) DEFAULT NULL, email VARCHAR(180) NOT NULL, locale VARCHAR(5) NOT NULL, source VARCHAR(20) NOT NULL, consent_text LONGTEXT NOT NULL, subscribed_at DATETIME NOT NULL, INDEX idx_newsletter_token (token), UNIQUE INDEX uniq_newsletter_email (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE newsletter_subscriber');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
