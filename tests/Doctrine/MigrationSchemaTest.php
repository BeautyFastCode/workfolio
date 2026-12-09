<?php

declare(strict_types=1);

namespace App\Tests\Doctrine;

use App\Portfolio\Shared\Infrastructure\Persistence\Doctrine\Entity\TechnologyItem;
use App\Portfolio\Shared\Infrastructure\Persistence\Doctrine\Entity\TechnologyItemTranslation;
use App\Shared\Domain\LocaleEnum;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Doctrine\ORM\Tools\SchemaValidator;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Uid\Uuid;

/**
 * @internal
 *
 * @coversNothing
 */
final class MigrationSchemaTest extends KernelTestCase
{
    public function test_migrations_create_the_schema_described_by_doctrine_metadata(): void
    {
        $kernel = self::bootKernel();

        $application = new Application($kernel);
        $application->setAutoExit(false);

        $command = $application->find('doctrine:migrations:migrate');
        $exitCode = new CommandTester($command)->execute([
            '--no-interaction' => true,
        ]);

        self::assertSame(Command::SUCCESS, $exitCode);

        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);

        $validator = new SchemaValidator($entityManager);

        self::assertSame([], $validator->validateMapping());

        $metadata = $entityManager->getMetadataFactory()->getAllMetadata();
        self::assertSame(
            ['DROP TABLE doctrine_migration_versions'],
            new SchemaTool($entityManager)->getUpdateSchemaSql($metadata),
        );
    }

    public function test_migrated_tile_names_can_be_edited_through_doctrine(): void
    {
        $application = new Application(self::bootKernel());
        $application->setAutoExit(false);
        $migration = new CommandTester($application->find('doctrine:migrations:migrate'));
        self::assertSame(Command::SUCCESS, $migration->execute([
            'version' => 'DoctrineMigrations\Version20260730110018',
            '--no-interaction' => true,
        ]));

        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $connection = $entityManager->getConnection();
        $groupId = Uuid::v7();
        $itemId = Uuid::v7();
        $createdAt = '2026-11-18 12:00:00';

        $connection->insert('app_technology_group', [
            'id' => $groupId->toBinary(),
            'position' => 2,
            'created_at' => $createdAt,
        ]);
        $connection->insert('app_technology_item', [
            'id' => $itemId->toBinary(),
            'group_id' => $groupId->toBinary(),
            'name' => 'PHP',
            'icon' => 'fa-solid fa-code',
            'position' => 3,
            'created_at' => $createdAt,
        ]);

        self::assertSame(Command::SUCCESS, $migration->execute(['--no-interaction' => true]));

        $item = $entityManager->find(TechnologyItem::class, $itemId);
        self::assertInstanceOf(TechnologyItem::class, $item);
        self::assertTrue($groupId->equals($item->getGroup()->getId()));
        self::assertSame('fa-solid fa-code', $item->getIcon());
        self::assertSame(3, $item->getPosition());
        self::assertSame('PHP', $item->getNamePl());
        self::assertSame('PHP', $item->getNameEn());

        $translation = $item->getTranslation(LocaleEnum::EN);
        self::assertInstanceOf(TechnologyItemTranslation::class, $translation);
        $translation->setName('PHP runtime');
        $entityManager->flush();
        $entityManager->clear();

        $item = $entityManager->find(TechnologyItem::class, $itemId);
        self::assertInstanceOf(TechnologyItem::class, $item);
        self::assertSame('PHP', $item->getNamePl());
        self::assertSame('PHP runtime', $item->getNameEn());
    }
}
