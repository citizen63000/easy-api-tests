<?php

namespace EasyApiTests\Tests\Unit\Crud;

use EasyApiTests\Crud\DeleteTestTrait;
use PHPUnit\Framework\TestCase;

class DeleteTestTraitTest extends TestCase
{
    public function testTraitExists(): void
    {
        $this->assertTrue(trait_exists(DeleteTestTrait::class));
    }

    public function testTraitUsesDeleteTestFunctionsTrait(): void
    {
        $traits = class_uses(DeleteTestTrait::class);
        $this->assertContains('EasyApiTests\Crud\Functions\DeleteTestFunctionsTrait', $traits);
    }

    public function testTestMethodsExist(): void
    {
        $reflection = new \ReflectionClass(DeleteTestTrait::class);

        $methods = ['testDelete', 'testDeleteNotFound', 'testDeleteWithoutAuthentication', 'testDeleteWithoutRight403'];

        foreach ($methods as $method) {
            $this->assertTrue($reflection->hasMethod($method), "Method {$method} should exist");
        }
    }

    public function testInitExecuteSetupOnAllTestExists(): void
    {
        $reflection = new \ReflectionClass(DeleteTestTrait::class);
        $this->assertTrue($reflection->hasMethod('initExecuteSetupOnAllTest'));
    }
}
