<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261206093619 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Phase 4: automatic promotions';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE promotion (id BINARY(16) NOT NULL, name VARCHAR(120) NOT NULL, label VARCHAR(120) NOT NULL, active TINYINT NOT NULL, discount_type VARCHAR(12) NOT NULL, value INT NOT NULL, minimum_subtotal INT DEFAULT NULL, starts_at DATETIME DEFAULT NULL, ends_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, customer_group_id BINARY(16) DEFAULT NULL, INDEX idx_promotion_active (active), INDEX IDX_C11D7DD1D2919A68 (customer_group_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE promotion_category (promotion_id BINARY(16) NOT NULL, category_id BINARY(16) NOT NULL, INDEX IDX_C018BD85139DF194 (promotion_id), INDEX IDX_C018BD8512469DE2 (category_id), PRIMARY KEY (promotion_id, category_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('ALTER TABLE promotion ADD CONSTRAINT FK_C11D7DD1D2919A68 FOREIGN KEY (customer_group_id) REFERENCES customer_group (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE promotion_category ADD CONSTRAINT FK_C018BD85139DF194 FOREIGN KEY (promotion_id) REFERENCES promotion (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE promotion_category ADD CONSTRAINT FK_C018BD8512469DE2 FOREIGN KEY (category_id) REFERENCES category (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE promotion DROP FOREIGN KEY FK_C11D7DD1D2919A68');
        $this->addSql('ALTER TABLE promotion_category DROP FOREIGN KEY FK_C018BD85139DF194');
        $this->addSql('ALTER TABLE promotion_category DROP FOREIGN KEY FK_C018BD8512469DE2');
        $this->addSql('DROP TABLE promotion');
        $this->addSql('DROP TABLE promotion_category');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
