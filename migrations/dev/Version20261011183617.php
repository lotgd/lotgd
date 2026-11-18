<?php
declare(strict_types=1);

namespace DoctrineMigrations\Dev;

use Doctrine\DBAL\Schema\PrimaryKeyConstraint;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;
use LotGD2\Doctrine\MySQLDependentTransactionalTrait;

final class Version20261011183617 extends AbstractMigration
{
    use MySQLDependentTransactionalTrait;

    public function getDescription(): string
    {
        return 'Adds a property column to scene table';
    }
    public function up(Schema $schema): void
    {
        $table = $schema->getTable("scene");
        $table->addColumn("properties", Types::JSON)->setNotnull(false);
    }

    public function down(Schema $schema): void
    {
        $table = $schema->getTable("scene");
        $table->dropColumn("properties");
    }
}
