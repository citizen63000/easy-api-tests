<?php

namespace EasyApiTests\Tests\Unit\DependencyInjection;

use EasyApiTests\DependencyInjection\Configuration;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Processor;

class ConfigurationTest extends TestCase
{
    public function testDefaultConfiguration(): void
    {
        $processor = new Processor();
        $config = $processor->processConfiguration(new Configuration(), []);

        $this->assertFalse($config['debug']);
        $this->assertFalse($config['skipped_as_true']);
        $this->assertNull($config['user_class']);
        $this->assertSame('username', $config['user_identity_property']);
        $this->assertSame('core.error.', $config['error_prefix']);
        $this->assertTrue($config['use_cache']);
        $this->assertSame(\DateTimeInterface::ATOM, $config['datetime_format']);
    }

    public function testCustomConfiguration(): void
    {
        $processor = new Processor();
        $config = $processor->processConfiguration(new Configuration(), [
            'easy_api_tests' => [
                'debug' => true,
                'skipped_as_true' => true,
                'user_class' => 'App\Entity\User',
                'user_identity_property' => 'email',
                'error_prefix' => 'app.error.',
                'use_cache' => false,
                'datetime_format' => 'Y-m-d',
            ],
        ]);

        $this->assertTrue($config['debug']);
        $this->assertTrue($config['skipped_as_true']);
        $this->assertSame('App\Entity\User', $config['user_class']);
        $this->assertSame('email', $config['user_identity_property']);
        $this->assertSame('app.error.', $config['error_prefix']);
        $this->assertFalse($config['use_cache']);
        $this->assertSame('Y-m-d', $config['datetime_format']);
    }

    public function testPartialConfiguration(): void
    {
        $processor = new Processor();
        $config = $processor->processConfiguration(new Configuration(), [
            'easy_api_tests' => [
                'debug' => true,
            ],
        ]);

        $this->assertTrue($config['debug']);
        // Others should keep default values
        $this->assertFalse($config['skipped_as_true']);
        $this->assertSame('username', $config['user_identity_property']);
        $this->assertTrue($config['use_cache']);
    }

    public function testRootNodeName(): void
    {
        $configuration = new Configuration();
        $treeBuilder = $configuration->getConfigTreeBuilder();
        $rootNode = $treeBuilder->buildTree();

        $this->assertSame('easy_api_tests', $rootNode->getName());
    }
}
