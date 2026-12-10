<?php

declare(strict_types=1);

namespace QUI\Projects;

use PHPUnit\Framework\TestCase;
use QUI;

final class MediaSetupTest extends TestCase
{
    public function testSetupCreatesAndRestoresTheProjectMediaDirectory(): void
    {
        $Project = $this->createMock(Project::class);
        $Project->method('getName')->willReturn('phpunit_media_setup_' . bin2hex(random_bytes(6)));

        $Media = new Media($Project);
        $path = $Media->getFullPath();
        $Connection = QUI::getDataBaseConnection();
        $SchemaManager = $Connection->createSchemaManager();
        $table = $Connection->getDatabasePlatform()->quoteSingleIdentifier($Media->getTable());

        try {
            self::assertDirectoryDoesNotExist($path);

            ProjectTestHelper::runAsSystemUser(static function () use ($Media): void {
                $Media->setup();
            });

            self::assertDirectoryExists($path);
            self::assertTrue(rmdir($path));

            ProjectTestHelper::runAsSystemUser(static function () use ($Media): void {
                $Media->setup();
            });

            self::assertDirectoryExists($path);
            $folders = $Connection->createQueryBuilder()
                ->select('id', 'type')
                ->from($table)
                ->executeQuery()
                ->fetchAllAssociative();

            self::assertCount(1, $folders);
            self::assertSame(1, (int)$folders[0]['id']);
            self::assertSame('folder', $folders[0]['type']);
        } finally {
            if (is_dir($path)) {
                rmdir($path);
            }

            foreach ([$Media->getTable('relations'), $Media->getTable()] as $tableName) {
                if ($SchemaManager->tablesExist([$tableName])) {
                    $SchemaManager->dropTable($tableName);
                }
            }
        }
    }
}
