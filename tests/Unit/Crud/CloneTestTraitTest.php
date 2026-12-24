<?php

namespace EasyApiTests\Tests\Unit\Crud;

use EasyApiTests\Crud\CloneTestTrait;
use PHPUnit\Framework\TestCase;

class CloneTestTraitTest extends TestCase
{
    public function testTraitExists(): void
    {
        $this->assertTrue(trait_exists(CloneTestTrait::class));
    }

    public function testTraitUsesCloneTestFunctionsTrait(): void
    {
        $traits = class_uses(CloneTestTrait::class);
        $this->assertContains('EasyApiTests\Crud\Functions\CloneTestFunctionsTrait', $traits);
    }

    public function testTestMethodsExist(): void
    {
        $reflection = new \ReflectionClass(CloneTestTrait::class);

        $methods = ['testClone', 'testCloneWithoutAuthentication', 'testCloneWithoutRights'];

        foreach ($methods as $method) {
            $this->assertTrue($reflection->hasMethod($method), "Method {$method} should exist");
            $reflectionMethod = $reflection->getMethod($method);
            $this->assertSame(0, $reflectionMethod->getNumberOfRequiredParameters());
        }
    }
}
