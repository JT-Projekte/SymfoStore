<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261205183300 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Phase 3: admin audit log';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE admin_audit_log (id BINARY(16) NOT NULL, actor VARCHAR(180) NOT NULL, action VARCHAR(10) NOT NULL, entity_type VARCHAR(80) NOT NULL, entity_id VARCHAR(64) NOT NULL, label VARCHAR(255) NOT NULL, changes JSON NOT NULL, occurred_at DATETIME NOT NULL, INDEX idx_audit_entity (entity_type, entity_id), INDEX idx_audit_occurred (occurred_at), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE admin_audit_log');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
