<?php

namespace Omnibridge\Doctrine\Tests\Omnibase;

use Base\Entity\Thread;
use Doctrine\DBAL\DriverManager;
use Base\Service\Model\ClassAliases;
use Doctrine\ORM\Mapping\MappingException;
use Doctrine\Persistence\Mapping\ClassMetadata;
use Doctrine\Persistence\Mapping\Driver\MappingDriver as PersistenceMappingDriver;
use Omnibridge\Doctrine\EntityManagers;
use Omnibridge\Doctrine\Omnibase\Mapping;
use Omnibridge\Doctrine\Omnibase\MappingDriver;
use Omnibridge\Doctrine\Tests\Fixtures\Outside\Post;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

/**
 * An entity outside the entity manager's paths, its parent inside: Doctrine's MappingException naming it, never a
 * discriminator resolved round and round until the memory is exhausted.
 */
final class MappingDriverTest extends TestCase
{
    public function testAnEntityOutsideThePathsIsRefusedByName(): void
    {
        if (!class_exists(Thread::class)) {
            self::markTestSkipped('omnisense/omnibase is not installed.');
        }
        $entityManager = EntityManagers::create(DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]), [\dirname((string) (new \ReflectionClass(Thread::class))->getFileName()), \dirname(__DIR__).'/Fixtures/Inside'], true, null, Mapping::configure(...));
        Mapping::register($entityManager, ['project_dir' => sys_get_temp_dir(), 'cache_dir' => sys_get_temp_dir().'/omnibridge-doctrine-mapping-driver-test', 'parameters' => ['base.uploader.storage' => 'local.uploads']]);
        $memory = ini_get('memory_limit');
        ini_set('memory_limit', '256M');

        try {
            $entityManager->getClassMetadata(Post::class);
            self::fail('An entity outside the paths was mapped.');
        } catch (MappingException $exception) {
            self::assertStringContainsString(Post::class, $exception->getMessage());
        } finally {
            ini_set('memory_limit', (string) $memory);
        }
    }

    /**
     * The fixtures after a purge: Doctrine's driver includes the entity files itself, and a method typed with the
     * App\ name (PHP asks no autoloader for a type) must still take the object.
     */
    #[RunInSeparateProcess]
    public function testTheAliasOfAClassTheDriverIncludedIsDeclared(): void
    {
        if (!class_exists(ClassAliases::class)) {
            self::markTestSkipped('omnisense/omnibase is not installed.');
        }
        ClassAliases::register();

        $inner = new class implements PersistenceMappingDriver {
            public function loadMetadataForClass(string $className, ClassMetadata $metadata): void
            {
            }

            public function getAllClassNames(): array
            {
                require_once \dirname(__DIR__).'/Fixtures/Included/Listed.php';

                return ['Base\\Tests\\OmnibridgeDoctrine\\Listed', \stdClass::class];
            }

            public function isTransient(string $className): bool
            {
                return false;
            }
        };

        $listed = (new MappingDriver($inner))->getAllClassNames();

        self::assertSame(['Base\\Tests\\OmnibridgeDoctrine\\Listed', \stdClass::class], $listed);
        self::assertTrue(class_exists('App\\Tests\\OmnibridgeDoctrine\\Listed', false), 'declared without being asked again');
        self::assertTrue(is_a(new \Base\Tests\OmnibridgeDoctrine\Listed(), 'App\\Tests\\OmnibridgeDoctrine\\Listed'), 'a type checked without autoloading');
        self::assertFalse(class_exists('App\\stdClass', false));
    }
}
