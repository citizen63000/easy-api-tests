<?php

namespace EasyApiTests\Tests\Unit\Crud;

use EasyApiTests\Crud\DeleteTestTrait;
use PHPUnit\Framework\TestCase;

class DeleteTestTraitTest extends TestCase
{
    public function testPublicEntryPointsDelegateWithExactArguments(): void
    {
        $harness = new DeleteTestTraitHarness('harness');

        $harness->testDelete();
        $harness->testDeleteNotFound();
        $harness->testDeleteWithoutAuthentication();
        $harness->testDeleteWithoutRight403();

        $this->assertSame([
            ['doTestDelete', []],
            ['doTestDeleteNotFound', ['missing-404']],
            ['doTestDeleteWithoutAuthentication', []],
            ['doTestDeleteWithoutRight', []],
        ], $harness->calls);
    }

    public function testInitExecuteSetupOnAllTestDisablesSetup(): void
    {
        DeleteTestTraitHarness::$executeSetupOnAllTest = true;

        DeleteTestTraitHarness::proxyInitExecuteSetupOnAllTest();

        $this->assertFalse(DeleteTestTraitHarness::$executeSetupOnAllTest);
    }
}

class DeleteTestTraitHarness extends TestCase
{
    use DeleteTestTrait;

    protected const string defaultEntityNotFoundId = 'missing-404';

    public static ?bool $executeSetupOnAllTest = null;
    public array $calls = [];

    public function doTestDelete(?string $id = null, array $additionalParameters = [], ?string $userLogin = null): void
    {
        $this->calls[] = [__FUNCTION__, \func_get_args()];
    }

    public function doTestDeleteNotFound(string $id, ?string $userLogin = null): void
    {
        $this->calls[] = [__FUNCTION__, \func_get_args()];
    }

    public function doTestDeleteWithoutAuthentication(?string $id = null): void
    {
        $this->calls[] = [__FUNCTION__, \func_get_args()];
    }

    public function doTestDeleteWithoutRight(?string $id = null, ?string $userLogin = null): void
    {
        $this->calls[] = [__FUNCTION__, \func_get_args()];
    }

    public static function proxyInitExecuteSetupOnAllTest(): void
    {
        static::initExecuteSetupOnAllTest();
    }
}
