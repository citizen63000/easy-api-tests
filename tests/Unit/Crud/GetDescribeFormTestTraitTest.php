<?php

namespace EasyApiTests\Tests\Unit\Crud;

use EasyApiTests\Crud\GetDescribeFormTestTrait;
use PHPUnit\Framework\TestCase;

class GetDescribeFormTestTraitTest extends TestCase
{
    public function testPublicEntryPointsDelegateWithExactArguments(): void
    {
        $harness = new GetDescribeFormTestTraitHarness('harness');

        $harness->testForPost();
        $harness->testForPut();
        $harness->testGetWithoutAuthentication();
        $harness->testGetWithoutRightC403();

        $this->assertSame([
            ['doTestGetDescribeFormForPost', []],
            ['doTestGetDescribeFormForPut', []],
            ['doTestGetDescribeFormWithoutAuthentication', []],
            ['doTestGetDescribeFormWithoutRight', []],
        ], $harness->calls);
    }

    public function testInitExecuteSetupOnAllTestDisablesSetup(): void
    {
        GetDescribeFormTestTraitHarness::$executeSetupOnAllTest = true;

        GetDescribeFormTestTraitHarness::proxyInitExecuteSetupOnAllTest();

        $this->assertFalse(GetDescribeFormTestTraitHarness::$executeSetupOnAllTest);
    }
}

class GetDescribeFormTestTraitHarness extends TestCase
{
    use GetDescribeFormTestTrait;

    public static ?bool $executeSetupOnAllTest = null;
    public array $calls = [];

    public function doTestGetDescribeFormForPost(array $params = [], ?string $userLogin = null): void
    {
        $this->calls[] = [__FUNCTION__, \func_get_args()];
    }

    public function doTestGetDescribeFormForPut(array $params = [], ?string $userLogin = null): void
    {
        $this->calls[] = [__FUNCTION__, \func_get_args()];
    }

    public function doTestGetDescribeFormWithoutAuthentication(array $params = []): void
    {
        $this->calls[] = [__FUNCTION__, \func_get_args()];
    }

    public function doTestGetDescribeFormWithoutRight(?string $userLogin = null, array $params = []): void
    {
        $this->calls[] = [__FUNCTION__, \func_get_args()];
    }

    public static function proxyInitExecuteSetupOnAllTest(): void
    {
        static::initExecuteSetupOnAllTest();
    }
}
