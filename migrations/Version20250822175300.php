<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20250822175300 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Converts tblProductData to utf8mb4_unicode_ci to ensure proper storage of UTF-8 characters.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE tblProductData CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    }

    public function down(Schema $schema): void
    {
        // $this->addSql("ALTER TABLE tblProductData CONVERT TO CHARACTER SET latin1 COLLATE latin1_swedish_ci");
    }
}
