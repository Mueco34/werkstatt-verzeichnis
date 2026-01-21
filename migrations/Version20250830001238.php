<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20250830001238 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Make workshop.lat and workshop.lng nullable';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE workshop MODIFY contact_email VARCHAR(180) NULL");
    }
    public function down(Schema $schema): void
    {
        $this->addSql("UPDATE workshop SET contact_email = '' WHERE contact_email IS NULL");
        $this->addSql("ALTER TABLE workshop MODIFY contact_email VARCHAR(180) NOT NULL");
    }
}
