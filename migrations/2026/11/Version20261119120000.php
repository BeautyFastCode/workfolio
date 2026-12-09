<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261119120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add nullable light theme image paths';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE app_task ADD COLUMN thumbnail_light VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE app_block_translation ADD COLUMN image_light VARCHAR(255) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE app_block_translation DROP COLUMN image_light');
        $this->addSql('ALTER TABLE app_task DROP COLUMN thumbnail_light');
    }
}
