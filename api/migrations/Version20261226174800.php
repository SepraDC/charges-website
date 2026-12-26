<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261226174800 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Allow charge amounts above 999.99';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE charge CHANGE amount amount NUMERIC(10, 2) NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE charge CHANGE amount amount NUMERIC(5, 2) NOT NULL');
    }
}
