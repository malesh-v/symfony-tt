<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20250823071139 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add columns for price and stock';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE tblProductData ADD decPrice NUMERIC(10, 2) DEFAULT 0 NOT NULL, ADD intStock INT DEFAULT 0 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE tblProductData DROP decPrice, DROP intStock');
    }
}
