<?php

namespace EasyApiTests\Tests\Unit\Crud;

use EasyApiTests\Crud\GetListTestTrait;
use PHPUnit\Framework\TestCase;

class GetListTestTraitTest extends TestCase
{
    public function testTraitExists(): void
    {
        $this->assertTrue(trait_exists(GetListTestTrait::class));
    }

    public function testTraitUsesGetListTestFunctionsTrait(): void
    {
        $traits = class_uses(GetListTestTrait::class);
        $this->assertContains('EasyApiTests\Crud\Functions\GetListTestFunctionsTrait', $traits);
    }

    public function testTestMethodsExist(): void
    {
        $reflection = new \ReflectionClass(GetListTestTrait::class);

        $methods = ['testGet', 'testGetAll', 'testGetPageLimit', 'testGetWithoutAuthentication', 'testGetWithoutRight'];

        foreach ($methods as $method) {
            $this->assertTrue($reflection->hasMethod($method), "Method {$method} should exist");
        }
    }

    public function testInitExecuteSetupOnAllTestExists(): void
    {
        $reflection = new \ReflectionClass(GetListTestTrait::class);
        $this->assertTrue($reflection->hasMethod('initExecuteSetupOnAllTest'));
    }

    public function testPaginationPropertiesExist(): void
    {
        $reflection = new \ReflectionClass(GetListTestTrait::class);

        $this->assertTrue($reflection->hasProperty('paginationPage'));
        $this->assertTrue($reflection->hasProperty('paginationLimit'));

        $prop = $reflection->getProperty('paginationPage');
        $this->assertSame(2, $prop->getDefaultValue());

        $prop = $reflection->getProperty('paginationLimit');
        $this->assertSame(3, $prop->getDefaultValue());
    }
}
