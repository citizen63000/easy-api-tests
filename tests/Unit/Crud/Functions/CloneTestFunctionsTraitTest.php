<?php

namespace EasyApiTests\Tests\Unit\Crud\Functions;

use EasyApiTests\Crud\Functions\CloneTestFunctionsTrait;
use PHPUnit\Framework\TestCase;

class CloneTestFunctionsTraitTest extends TestCase
{
    public function testTraitExists(): void
    {
        $this->assertTrue(trait_exists(CloneTestFunctionsTrait::class));
    }

    public function testTraitUsesCrudFunctionsTestTrait(): void
    {
        $traits = class_uses(CloneTestFunctionsTrait::class);
        $this->assertContains('EasyApiTests\Crud\Functions\CrudFunctionsTestTrait', $traits);
    }

    public function testMethodsExist(): void
    {
        $reflection = new \ReflectionClass(CloneTestFunctionsTrait::class);

        $methods = ['doTestClone', 'doTestCloneWithoutAuthentication', 'doTestCloneWithoutRight', 'doTestCloneForbiddenAction'];

        foreach ($methods as $method) {
            $this->assertTrue($reflection->hasMethod($method), "Method {$method} should exist");
        }
    }

    public function testDoTestCloneSignature(): void
    {
        $reflection = new \ReflectionMethod(CloneTestFunctionsTrait::class, 'doTestClone');
        $params = $reflection->getParameters();

        $this->assertSame('id', $params[0]->getName());
        $this->assertSame('filename', $params[1]->getName());
        $this->assertSame('params', $params[2]->getName());
        $this->assertSame('testGetAfterClone', $params[3]->getName());
        $this->assertSame('userLogin', $params[4]->getName());

        $this->assertNull($params[0]->getDefaultValue());
        $this->assertSame('clone.json', $params[1]->getDefaultValue());
        $this->assertSame([], $params[2]->getDefaultValue());
        $this->assertTrue($params[3]->getDefaultValue());
        $this->assertNull($params[4]->getDefaultValue());
    }

    public function testDoTestCloneForbiddenActionSignature(): void
    {
        $reflection = new \ReflectionMethod(CloneTestFunctionsTrait::class, 'doTestCloneForbiddenAction');
        $params = $reflection->getParameters();

        $this->assertSame('id', $params[0]->getName());
        $this->assertSame('params', $params[1]->getName());
        $this->assertSame('userLogin', $params[2]->getName());
        $this->assertSame('messages', $params[3]->getName());
        $this->assertSame('errorCode', $params[4]->getName());

        $this->assertNull($params[0]->getDefaultValue());
        $this->assertSame([], $params[1]->getDefaultValue());
        $this->assertNull($params[2]->getDefaultValue());
        $this->assertNull($params[3]->getDefaultValue());
    }
}
