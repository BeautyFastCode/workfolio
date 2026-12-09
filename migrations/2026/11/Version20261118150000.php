<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261118150000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Move technology item names to Polish and English translations';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE app_technology_item_translation (
                id BLOB NOT NULL,
                name VARCHAR(255) NOT NULL,
                locale VARCHAR(5) NOT NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME DEFAULT NULL,
                technology_item_id BLOB NOT NULL,
                PRIMARY KEY (id),
                CONSTRAINT FK_7BD81DA6532117E8 FOREIGN KEY (technology_item_id)
                    REFERENCES app_technology_item (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE
            )
            SQL);
        $this->addSql('CREATE UNIQUE INDEX uniq_technology_item_translation ON app_technology_item_translation (technology_item_id, locale)');
        $this->addSql('CREATE INDEX IDX_7BD81DA6532117E8 ON app_technology_item_translation (technology_item_id)');

        // Doctrine binds binary UUIDs as strings on SQLite. Match its TEXT storage class.
        $this->addSql(<<<'SQL'
            INSERT INTO app_technology_item_translation (id, name, locale, created_at, updated_at, technology_item_id)
            SELECT CAST(randomblob(6) || x'40' || randomblob(1) || x'80' || randomblob(7) AS TEXT),
                   item.name, locales.locale, item.created_at, item.updated_at, item.id
            FROM app_technology_item item
            CROSS JOIN (SELECT 'pl' AS locale UNION ALL SELECT 'en') locales
            SQL);
        $this->addSql('ALTER TABLE app_technology_item DROP COLUMN name');
    }

    public function down(Schema $schema): void
    {
        $this->addSql("ALTER TABLE app_technology_item ADD COLUMN name VARCHAR(255) NOT NULL DEFAULT ''");
        $this->addSql(<<<'SQL'
            UPDATE app_technology_item
            SET name = COALESCE(
                (SELECT name FROM app_technology_item_translation
                 WHERE technology_item_id = app_technology_item.id AND locale = 'pl'),
                (SELECT name FROM app_technology_item_translation
                 WHERE technology_item_id = app_technology_item.id AND locale = 'en'),
                ''
            )
            SQL);
        $this->addSql('DROP TABLE app_technology_item_translation');
    }
}
