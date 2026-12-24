<?php

namespace EasyApiTests\Tests\Unit\DependencyInjection;

use EasyApiTests\DependencyInjection\EasyApiTestsExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;

class EasyApiTestsExtensionTest extends TestCase
{
    public function testLoadWithDefaultConfig(): void
    {
        $container = new ContainerBuilder();
        $extension = new EasyApiTestsExtension();

        $extension->load([], $container);

        $this->assertTrue($container->hasParameter('easy_api_tests.debug'));
        $this->assertFalse($container->getParameter('easy_api_tests.debug'));
        $this->assertTrue($container->hasParameter('easy_api_tests.skipped_as_true'));
        $this->assertFalse($container->getParameter('easy_api_tests.skipped_as_true'));
        $this->assertTrue($container->hasParameter('easy_api_tests.user_class'));
        $this->assertNull($container->getParameter('easy_api_tests.user_class'));
        $this->assertTrue($container->hasParameter('easy_api_tests.user_identity_property'));
        $this->assertSame('username', $container->getParameter('easy_api_tests.user_identity_property'));
        $this->assertTrue($container->hasParameter('easy_api_tests.error_prefix'));
        $this->assertSame('core.error.', $container->getParameter('easy_api_tests.error_prefix'));
        $this->assertTrue($container->hasParameter('easy_api_tests.use_cache'));
        $this->assertTrue($container->getParameter('easy_api_tests.use_cache'));
        $this->assertTrue($container->hasParameter('easy_api_tests.datetime_format'));
        $this->assertSame(\DateTimeInterface::ATOM, $container->getParameter('easy_api_tests.datetime_format'));
    }

    public function testLoadWithCustomConfig(): void
    {
        $container = new ContainerBuilder();
        $extension = new EasyApiTestsExtension();

        $extension->load([
            'easy_api_tests' => [
                'debug' => true,
                'user_class' => 'App\Entity\CustomUser',
                'error_prefix' => 'custom.error.',
            ],
        ], $container);

        $this->assertTrue($container->getParameter('easy_api_tests.debug'));
        $this->assertSame('App\Entity\CustomUser', $container->getParameter('easy_api_tests.user_class'));
        $this->assertSame('custom.error.', $container->getParameter('easy_api_tests.error_prefix'));
        // Default values for non-provided config
        $this->assertSame('username', $container->getParameter('easy_api_tests.user_identity_property'));
        $this->assertTrue($container->getParameter('easy_api_tests.use_cache'));
    }

    public function testLoadParametersFromConfigurationWithNestedArray(): void
    {
        $container = new ContainerBuilder();
        $extension = new EasyApiTestsExtension();

        // Use reflection to test the protected method with nested arrays
        $reflection = new \ReflectionClass($extension);
        $method = $reflection->getMethod('loadParametersFromConfiguration');
        $method->setAccessible(true);

        $method->invoke($extension, [
            'level1' => [
                'level2' => 'value',
            ],
        ], $container, 'test');

        $this->assertTrue($container->hasParameter('test.level1.level2'));
        $this->assertSame('value', $container->getParameter('test.level1.level2'));
    }

    public function testGetAlias(): void
    {
        $extension = new EasyApiTestsExtension();

        $this->assertSame('easy_api_tests', $extension->getAlias());
    }
}
