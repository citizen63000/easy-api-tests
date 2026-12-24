<?php

namespace EasyApiTests\Tests\Unit\Crud;

use EasyApiTests\Crud\DownloadTestTrait;
use PHPUnit\Framework\TestCase;

class DownloadTestTraitTest extends TestCase
{
    public function testTraitExists(): void
    {
        $this->assertTrue(trait_exists(DownloadTestTrait::class));
    }

    public function testTraitUsesDownloadTestFunctionsTrait(): void
    {
        $traits = class_uses(DownloadTestTrait::class);
        $this->assertContains('EasyApiTests\Crud\Functions\DownloadTestFunctionsTrait', $traits);
    }

    public function testTraitUsesGetTestFunctionsTrait(): void
    {
        $traits = class_uses(DownloadTestTrait::class);
        $this->assertContains('EasyApiTests\Crud\Functions\GetTestFunctionsTrait', $traits);
    }

    public function testTestMethodsExist(): void
    {
        $reflection = new \ReflectionClass(DownloadTestTrait::class);

        $methods = ['testDownload', 'testGetNotFound', 'testGetWithoutAuthentication', 'testGetWithoutRight'];

        foreach ($methods as $method) {
            $this->assertTrue($reflection->hasMethod($method), "Method {$method} should exist");
        }
    }

    public function testInitExecuteSetupOnAllTestExists(): void
    {
        $reflection = new \ReflectionClass(DownloadTestTrait::class);
        $this->assertTrue($reflection->hasMethod('initExecuteSetupOnAllTest'));
    }

    public function testGetGetRouteNameOverridden(): void
    {
        $reflection = new \ReflectionClass(DownloadTestTrait::class);
        $this->assertTrue($reflection->hasMethod('getGetRouteName'));
    }
}
