<?php

namespace EasyApiTests\Tests\Unit\Crud;

use EasyApiTests\Crud\GetTestTrait;
use PHPUnit\Framework\TestCase;

class GetTestTraitTest extends TestCase
{
    public function testPublicEntryPointsDelegateWithExactArguments(): void
    {
        $harness = new GetTestTraitHarness('harness');

        $harness->testGet();
        $harness->testGetNotFound();
        $harness->testGetWithoutAuthentication();
        $harness->testGetWithoutRight();

        $this->assertSame([
            ['doTestGet', ['entity-42']],
            ['doTestGetNotFound', []],
            ['doTestGetWithoutAuthentication', []],
            ['doTestGetWithoutRight', []],
        ], $harness->calls);
    }

    public function testInitExecuteSetupOnAllTestDisablesSetup(): void
    {
        GetTestTraitHarness::$executeSetupOnAllTest = true;

        GetTestTraitHarness::proxyInitExecuteSetupOnAllTest();

        $this->assertFalse(GetTestTraitHarness::$executeSetupOnAllTest);
    }
}

class GetTestTraitHarness extends TestCase
{
    use GetTestTrait;

    protected const string defaultEntityId = 'entity-42';

    public static ?bool $executeSetupOnAllTest = null;
    public array $calls = [];

    public function doTestGet(?string $id = null, string $filename = 'nominalCase.json', ?string $userLogin = null): void
    {
        $this->calls[] = [__FUNCTION__, \func_get_args()];
    }

    public function doTestGetNotFound(?string $id = null, ?string $userLogin = null): void
    {
        $this->calls[] = [__FUNCTION__, \func_get_args()];
    }

    public function doTestGetWithoutAuthentication(?string $id = null): void
    {
        $this->calls[] = [__FUNCTION__, \func_get_args()];
    }

    public function doTestGetWithoutRight(?string $id = null, ?string $userLogin = null): void
    {
        $this->calls[] = [__FUNCTION__, \func_get_args()];
    }

    public static function proxyInitExecuteSetupOnAllTest(): void
    {
        static::initExecuteSetupOnAllTest();
    }
}
