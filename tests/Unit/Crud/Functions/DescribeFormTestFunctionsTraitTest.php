<?php

namespace EasyApiTests\Tests\Unit\Crud\Functions;

use EasyApiTests\Crud\Functions\DescribeFormTestFunctionsTrait;
use PHPUnit\Framework\TestCase;

class DescribeFormTestFunctionsTraitTest extends TestCase
{
    public function testTraitExists(): void
    {
        $this->assertTrue(trait_exists(DescribeFormTestFunctionsTrait::class));
    }

    public function testTraitUsesCrudFunctionsTestTrait(): void
    {
        $traits = class_uses(DescribeFormTestFunctionsTrait::class);
        $this->assertContains('EasyApiTests\Crud\Functions\CrudFunctionsTestTrait', $traits);
    }

    public function testMethodsExist(): void
    {
        $reflection = new \ReflectionClass(DescribeFormTestFunctionsTrait::class);

        $methods = ['doGetTest', 'doTestGetDescribeFormForPost', 'doTestGetDescribeFormForPut',
            'doTestGetDescribeFormWithoutAuthentication', 'doTestGetDescribeFormWithoutRight', 'setUpBeforeClass'];

        foreach ($methods as $method) {
            $this->assertTrue($reflection->hasMethod($method), "Method {$method} should exist");
        }
    }

    public function testDoGetTestSignature(): void
    {
        $reflection = new \ReflectionMethod(DescribeFormTestFunctionsTrait::class, 'doGetTest');
        $params = $reflection->getParameters();

        $this->assertSame('method', $params[0]->getName());
        $this->assertSame('params', $params[1]->getName());
        $this->assertSame('userLogin', $params[2]->getName());
        $this->assertSame('filename', $params[3]->getName());
    }

    public function testDoTestGetDescribeFormForPostSignature(): void
    {
        $reflection = new \ReflectionMethod(DescribeFormTestFunctionsTrait::class, 'doTestGetDescribeFormForPost');
        $params = $reflection->getParameters();

        $this->assertSame('params', $params[0]->getName());
        $this->assertSame('userLogin', $params[1]->getName());
        $this->assertSame([], $params[0]->getDefaultValue());
        $this->assertNull($params[1]->getDefaultValue());
    }

    public function testDoTestGetDescribeFormForPutSignature(): void
    {
        $reflection = new \ReflectionMethod(DescribeFormTestFunctionsTrait::class, 'doTestGetDescribeFormForPut');
        $params = $reflection->getParameters();

        $this->assertSame('params', $params[0]->getName());
        $this->assertSame('userLogin', $params[1]->getName());
    }
}
