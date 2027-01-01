<?php

namespace Vich\UploaderBundle\Tests\Command;

use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Persistence\Mapping\ClassMetadataFactory;
use Doctrine\Persistence\ObjectManager;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Vich\UploaderBundle\Command\CleanupCommand;
use Vich\UploaderBundle\Mapping\PropertyMappingFactoryInterface;
use Vich\UploaderBundle\Mapping\PropertyMappingInterface;
use Vich\UploaderBundle\Storage\StorageInterface;
use Vich\UploaderBundle\Storage\StoredFile;
use Vich\UploaderBundle\Tests\DummyEntity;
use Vich\UploaderBundle\Tests\Stub\TestQueryBuilderInterface;
use Vich\UploaderBundle\Tests\Stub\TestQueryInterface;
use Vich\UploaderBundle\Tests\Stub\TestRepositoryInterface;

final class CleanupCommandPathTest extends AbstractCommandTestCase
{
    public static function nonCanonicalUploadDirProvider(): iterable
    {
        yield 'leading slash' => ['/images', 'images'];
        yield 'doubled slash' => ['a//b', 'a/b'];
        yield 'dot segment' => ['./images', 'images'];
        yield 'parent segment' => ['a/../images', 'images'];
    }

    #[Test]
    #[DataProvider('nonCanonicalUploadDirProvider')]
    public function commandKeepsReferencedFileWithNonCanonicalUploadDir(string $uploadDir, string $storedDir): void
    {
        $removed = $this->removedFiles($uploadDir, [$storedDir.'/x.png', $storedDir.'/orphan.png']);

        self::assertSame([[$storedDir, 'orphan.png']], $removed);
    }

    #[Test]
    public function commandKeepsReferencedFileListedWithLiteralLeadingSlash(): void
    {
        self::assertSame([], $this->removedFiles('/images', ['/images/x.png']));
    }

    #[Test]
    public function commandRemovesOrphanUsingItsOriginalDirectory(): void
    {
        self::assertSame([['/images', 'orphan.png']], $this->removedFiles('/images', ['/images/orphan.png']));
    }

    /**
     * Runs the cleanup with one entity referencing "x.png" in the given upload directory.
     *
     * @param string[] $storedPaths
     *
     * @return array<array{?string, string}> directory and file name of each removed file
     */
    private function removedFiles(string $uploadDir, array $storedPaths): array
    {
        $reader = $this->stubMetadataReader();
        $reader->method('getUploadableClasses')->willReturn([DummyEntity::class]);
        $reader->method('getUploadableFields')->willReturn(['file' => ['mapping' => 'test_mapping']]);

        $fileName = null;
        $mapping = self::createStub(PropertyMappingInterface::class);
        $mapping->method('getMappingName')->willReturn('test_mapping');
        $mapping->method('getFileName')->willReturn('x.png');
        $mapping->method('getUploadDir')->willReturn($uploadDir);
        $mapping->method('setFileName')->willReturnCallback(static function (object $object, string $name) use (&$fileName): void {
            $fileName = $name;
        });

        $mappingFactory = self::createStub(PropertyMappingFactoryInterface::class);
        $mappingFactory->method('fromField')->willReturn($mapping);

        $removed = [];
        $storage = self::createStub(StorageInterface::class);
        $storage->method('listFiles')->willReturn(\array_map(static fn (string $path): StoredFile => new StoredFile($path, \time() - 7200), $storedPaths));
        $storage->method('remove')->willReturnCallback(static function (object $object, PropertyMappingInterface $mapping, ?string $dir) use (&$removed, &$fileName): bool {
            $removed[] = [$dir, $fileName];

            return true;
        });

        $command = new CleanupCommand($storage, $mappingFactory, $reader, [$this->stubManagerRegistry()], ['test_mapping' => []]);
        $this->executeCommand('vich:cleanup', $command, ['--force' => true]);

        return $removed;
    }

    private function stubManagerRegistry(): ManagerRegistry
    {
        $query = self::createStub(TestQueryInterface::class);
        $query->method('getSingleScalarResult')->willReturn(1);
        $query->method('getResult')->willReturn([new DummyEntity()]);

        $queryBuilder = self::createStub(TestQueryBuilderInterface::class);
        $queryBuilder->method('select')->willReturnSelf();
        $queryBuilder->method('setFirstResult')->willReturnSelf();
        $queryBuilder->method('setMaxResults')->willReturnSelf();
        $queryBuilder->method('getQuery')->willReturn($query);

        $repository = self::createStub(TestRepositoryInterface::class);
        $repository->method('createQueryBuilder')->willReturn($queryBuilder);

        $metadataFactory = self::createStub(ClassMetadataFactory::class);
        $metadataFactory->method('isTransient')->willReturn(false);

        $objectManager = self::createStub(ObjectManager::class);
        $objectManager->method('getMetadataFactory')->willReturn($metadataFactory);
        $objectManager->method('getRepository')->willReturn($repository);

        $managerRegistry = self::createStub(ManagerRegistry::class);
        $managerRegistry->method('getManagers')->willReturn([$objectManager]);

        return $managerRegistry;
    }
}
