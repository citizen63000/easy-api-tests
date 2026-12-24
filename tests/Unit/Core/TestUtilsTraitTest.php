<?php

namespace EasyApiTests\Tests\Unit\Core;

use EasyApiTests\Core\TestUtilsTrait;
use PHPUnit\Framework\TestCase;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\DependencyInjection\ContainerInterface;

class TestUtilsTraitTest extends TestCase
{
    use TestUtilsTrait;

    private static ?ContainerInterface $mockContainer = null;

    protected static function getContainer(): ContainerInterface
    {
        return self::$mockContainer ?? new Container();
    }

    public static function setMockContainer(ContainerInterface $container): void
    {
        self::$mockContainer = $container;
    }

    protected function tearDown(): void
    {
        self::$mockContainer = null;
    }

    public function testGetReturnsServiceFromContainer(): void
    {
        $container = $this->createMock(ContainerInterface::class);
        $expectedService = new \stdClass();
        $container->expects($this->once())
            ->method('get')
            ->with('test.service', Container::EXCEPTION_ON_INVALID_REFERENCE)
            ->willReturn($expectedService);

        self::setMockContainer($container);

        $result = static::get('test.service');

        $this->assertSame($expectedService, $result);
    }

    public function testGetWithCustomInvalidBehavior(): void
    {
        $container = $this->createMock(ContainerInterface::class);
        $container->expects($this->once())
            ->method('get')
            ->with('test.service', Container::NULL_ON_INVALID_REFERENCE)
            ->willReturn(null);

        self::setMockContainer($container);

        $result = static::get('test.service', Container::NULL_ON_INVALID_REFERENCE);

        $this->assertNull($result);
    }

    public function testGetDoctrineReturnsNullWhenServiceNotFound(): void
    {
        $container = $this->createMock(ContainerInterface::class);
        $container->expects($this->once())
            ->method('get')
            ->with('doctrine')
            ->willThrowException(new \Exception('Service not found'));

        self::setMockContainer($container);

        $result = static::getDoctrine();

        $this->assertNull($result);
    }

    public function testGetDoctrineReturnsManagerRegistry(): void
    {
        $mockRegistry = $this->createMock(\Doctrine\Persistence\ManagerRegistry::class);
        $container = $this->createMock(ContainerInterface::class);
        $container->expects($this->once())
            ->method('get')
            ->with('doctrine')
            ->willReturn($mockRegistry);

        self::setMockContainer($container);

        $result = static::getDoctrine();

        $this->assertSame($mockRegistry, $result);
    }

    public function testGetCacheReturnsCacheItemPool(): void
    {
        $mockCache = $this->createMock(CacheItemPoolInterface::class);
        $container = $this->createMock(ContainerInterface::class);
        $container->expects($this->once())
            ->method('get')
            ->with('cache.app')
            ->willReturn($mockCache);

        self::setMockContainer($container);

        $result = static::getCache();

        $this->assertSame($mockCache, $result);
    }

    public function testGetEntityManagerCallsGetDoctrine(): void
    {
        $mockEm = $this->createMock(\Doctrine\Persistence\ObjectManager::class);
        $mockRegistry = $this->createMock(\Doctrine\Persistence\ManagerRegistry::class);
        $mockRegistry->expects($this->once())
            ->method('getManager')
            ->with(null)
            ->willReturn($mockEm);

        $container = $this->createMock(ContainerInterface::class);
        $container->expects($this->once())
            ->method('get')
            ->with('doctrine')
            ->willReturn($mockRegistry);

        self::setMockContainer($container);

        $result = static::getEntityManager();

        $this->assertSame($mockEm, $result);
    }

    public function testGetEntityManagerWithName(): void
    {
        $mockEm = $this->createMock(\Doctrine\Persistence\ObjectManager::class);
        $mockRegistry = $this->createMock(\Doctrine\Persistence\ManagerRegistry::class);
        $mockRegistry->expects($this->once())
            ->method('getManager')
            ->with('custom')
            ->willReturn($mockEm);

        $container = $this->createMock(ContainerInterface::class);
        $container->expects($this->once())
            ->method('get')
            ->with('doctrine')
            ->willReturn($mockRegistry);

        self::setMockContainer($container);

        $result = static::getEntityManager('custom');

        $this->assertSame($mockEm, $result);
    }

    public function testGetRepositoryReturnsRepository(): void
    {
        $mockRepo = $this->createMock(\Doctrine\Persistence\ObjectRepository::class);
        $mockEm = $this->createMock(\Doctrine\Persistence\ObjectManager::class);
        $mockEm->expects($this->once())
            ->method('getRepository')
            ->with('App\Entity\TestEntity')
            ->willReturn($mockRepo);

        $mockRegistry = $this->createMock(\Doctrine\Persistence\ManagerRegistry::class);
        $mockRegistry->expects($this->once())
            ->method('getManager')
            ->willReturn($mockEm);

        $container = $this->createMock(ContainerInterface::class);
        $container->expects($this->once())
            ->method('get')
            ->with('doctrine')
            ->willReturn($mockRegistry);

        self::setMockContainer($container);

        $result = static::getRepository('App\Entity\TestEntity');

        $this->assertSame($mockRepo, $result);
    }

    public function testPersistAndFlushPersistsAndFlushesEntity(): void
    {
        $entity = new \stdClass();
        $mockEm = $this->createMock(\Doctrine\Persistence\ObjectManager::class);
        $mockEm->expects($this->once())
            ->method('persist')
            ->with($entity);
        $mockEm->expects($this->once())
            ->method('flush');

        $mockRegistry = $this->createMock(\Doctrine\Persistence\ManagerRegistry::class);
        $mockRegistry->expects($this->once())
            ->method('getManager')
            ->willReturn($mockEm);

        $container = $this->createMock(ContainerInterface::class);
        $container->expects($this->once())
            ->method('get')
            ->with('doctrine')
            ->willReturn($mockRegistry);

        self::setMockContainer($container);

        $result = static::persistAndFlush($entity);

        $this->assertSame($entity, $result);
    }
}
