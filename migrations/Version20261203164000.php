<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261203164000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add a unique nickname to users';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE app_user ADD nickname VARCHAR(80) DEFAULT NULL');
        $this->addSql('CREATE UNIQUE INDEX uniq_app_user_nickname ON app_user (nickname)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX uniq_app_user_nickname ON app_user');
        $this->addSql('ALTER TABLE app_user DROP nickname');
    }
}
