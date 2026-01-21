<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20250906000100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add password reset fields to user table';
    }

    public function up(Schema $schema): void
    {
        // MySQL / MariaDB
        $this->addSql("ALTER TABLE `user`
            ADD `reset_token` VARCHAR(100) DEFAULT NULL,
            ADD `reset_token_expires_at` DATETIME DEFAULT NULL
        ");
    }

    public function down(Schema $schema): void
    {
        // rollback
        $this->addSql("ALTER TABLE `user`
            DROP COLUMN `reset_token`,
            DROP COLUMN `reset_token_expires_at`
        ");
    }
}
