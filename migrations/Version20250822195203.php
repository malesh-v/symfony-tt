<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20250822195203 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ensure strProductCode index name matches Doctrine naming convention';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE tblProductData RENAME INDEX strproductcode TO UNIQ_2C11248662F10A58');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE tblProductData RENAME INDEX uniq_2c11248662f10a58 TO strProductCode');
    }
}
