<?php

namespace EasyApiTests\Tests\Unit\Crud\Functions;

use EasyApiTests\Crud\Functions\Generic401TestTrait;
use PHPUnit\Framework\TestCase;

class Generic401TestTraitTest extends TestCase
{
    public function testTraitExists(): void
    {
        $this->assertTrue(trait_exists(Generic401TestTrait::class));
    }

    public function testTestGet401MethodExists(): void
    {
        $reflection = new \ReflectionClass(Generic401TestTrait::class);
        $this->assertTrue($reflection->hasMethod('testGet401'));
    }

    public function testTestGet401HasNoRequiredParameters(): void
    {
        $reflection = new \ReflectionMethod(Generic401TestTrait::class, 'testGet401');
        $this->assertSame(0, $reflection->getNumberOfRequiredParameters());
    }

    public function testTestGet401IsPublic(): void
    {
        $reflection = new \ReflectionMethod(Generic401TestTrait::class, 'testGet401');
        $this->assertTrue($reflection->isPublic());
    }
}
