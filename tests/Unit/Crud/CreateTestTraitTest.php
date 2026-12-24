<?php

namespace EasyApiTests\Tests\Unit\Crud;

use EasyApiTests\Crud\CreateTestTrait;
use PHPUnit\Framework\TestCase;

class CreateTestTraitTest extends TestCase
{
    public function testTraitExists(): void
    {
        $this->assertTrue(trait_exists(CreateTestTrait::class));
    }

    public function testTraitUsesCreateTestFunctionsTrait(): void
    {
        $traits = class_uses(CreateTestTrait::class);
        $this->assertContains('EasyApiTests\Crud\Functions\CreateTestFunctionsTrait', $traits);
    }

    public function testTestMethodsExist(): void
    {
        $reflection = new \ReflectionClass(CreateTestTrait::class);

        $methods = ['testCreateWithAllFields', 'testCreateWithOnlyRequiredFields',
            'testCreateWithoutRequiredFields', 'testCreateWithoutAuthentication', 'testCreateWithoutRights'];

        foreach ($methods as $method) {
            $this->assertTrue($reflection->hasMethod($method), "Method {$method} should exist");
            $reflectionMethod = $reflection->getMethod($method);
            $this->assertSame(0, $reflectionMethod->getNumberOfRequiredParameters());
        }
    }
}
