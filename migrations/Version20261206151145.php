<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261206151145 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Phase 4: API tokens, webhook endpoints';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE api_token (id BINARY(16) NOT NULL, name VARCHAR(80) NOT NULL, scope VARCHAR(10) NOT NULL, token_hash VARCHAR(64) NOT NULL, prefix VARCHAR(12) NOT NULL, active TINYINT NOT NULL, created_at DATETIME NOT NULL, last_used_at DATETIME DEFAULT NULL, UNIQUE INDEX uniq_api_token_hash (token_hash), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE webhook_endpoint (id BINARY(16) NOT NULL, url VARCHAR(500) NOT NULL, events JSON NOT NULL, secret VARCHAR(64) NOT NULL, active TINYINT NOT NULL, created_at DATETIME NOT NULL, last_delivery_at DATETIME DEFAULT NULL, last_status SMALLINT DEFAULT NULL, last_error VARCHAR(255) DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE api_token');
        $this->addSql('DROP TABLE webhook_endpoint');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
