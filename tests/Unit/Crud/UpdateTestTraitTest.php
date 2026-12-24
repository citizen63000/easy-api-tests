<?php

namespace EasyApiTests\Tests\Unit\Crud;

use EasyApiTests\Crud\UpdateTestTrait;
use PHPUnit\Framework\TestCase;

class UpdateTestTraitTest extends TestCase
{
    public function testTraitExists(): void
    {
        $this->assertTrue(trait_exists(UpdateTestTrait::class));
    }

    public function testTraitUsesUpdateTestFunctionsTrait(): void
    {
        $traits = class_uses(UpdateTestTrait::class);
        $this->assertContains('EasyApiTests\Crud\Functions\UpdateTestFunctionsTrait', $traits);
    }

    public function testTestMethodsExist(): void
    {
        $reflection = new \ReflectionClass(UpdateTestTrait::class);

        $methods = ['testPutExistingEntity', 'testPutUnexistingEntity', 'testPutWithoutAuthentication', 'testPutWithoutRight'];

        foreach ($methods as $method) {
            $this->assertTrue($reflection->hasMethod($method), "Method {$method} should exist");
            $reflectionMethod = $reflection->getMethod($method);
            $this->assertSame(0, $reflectionMethod->getNumberOfRequiredParameters());
        }
    }
}
