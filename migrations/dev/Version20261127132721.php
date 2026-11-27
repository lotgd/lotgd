<?php
declare(strict_types=1);

namespace DoctrineMigrations\Dev;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261127132721 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Adds a properties column to specials to store arbitrary data.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE specialty ADD properties JSON NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE specialty DROP properties');
    }
}
