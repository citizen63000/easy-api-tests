<?php

namespace EasyApiTests\Tests\Unit\Crud;

use EasyApiTests\Crud\GetDescribeFormTestTrait;
use PHPUnit\Framework\TestCase;

class GetDescribeFormTestTraitTest extends TestCase
{
    public function testTraitExists(): void
    {
        $this->assertTrue(trait_exists(GetDescribeFormTestTrait::class));
    }

    public function testTraitUsesDescribeFormTestFunctionsTrait(): void
    {
        $traits = class_uses(GetDescribeFormTestTrait::class);
        $this->assertContains('EasyApiTests\Crud\Functions\DescribeFormTestFunctionsTrait', $traits);
    }

    public function testTestMethodsExist(): void
    {
        $reflection = new \ReflectionClass(GetDescribeFormTestTrait::class);

        $methods = ['testForPost', 'testForPut', 'testGetWithoutAuthentication', 'testGetWithoutRightC403'];

        foreach ($methods as $method) {
            $this->assertTrue($reflection->hasMethod($method), "Method {$method} should exist");
        }
    }

    public function testInitExecuteSetupOnAllTestExists(): void
    {
        $reflection = new \ReflectionClass(GetDescribeFormTestTrait::class);
        $this->assertTrue($reflection->hasMethod('initExecuteSetupOnAllTest'));
    }
}
