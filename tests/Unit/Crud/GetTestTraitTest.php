<?php

namespace EasyApiTests\Tests\Unit\Crud;

use EasyApiTests\Crud\GetTestTrait;
use PHPUnit\Framework\TestCase;

class GetTestTraitTest extends TestCase
{
    public function testTraitExists(): void
    {
        $this->assertTrue(trait_exists(GetTestTrait::class));
    }

    public function testTraitUsesGetTestFunctionsTrait(): void
    {
        $traits = class_uses(GetTestTrait::class);
        $this->assertContains('EasyApiTests\Crud\Functions\GetTestFunctionsTrait', $traits);
    }

    public function testTestMethodsExist(): void
    {
        $reflection = new \ReflectionClass(GetTestTrait::class);

        $methods = ['testGet', 'testGetNotFound', 'testGetWithoutAuthentication', 'testGetWithoutRight'];

        foreach ($methods as $method) {
            $this->assertTrue($reflection->hasMethod($method), "Method {$method} should exist");
        }
    }

    public function testInitExecuteSetupOnAllTestExists(): void
    {
        $reflection = new \ReflectionClass(GetTestTrait::class);
        $this->assertTrue($reflection->hasMethod('initExecuteSetupOnAllTest'));
    }
}
