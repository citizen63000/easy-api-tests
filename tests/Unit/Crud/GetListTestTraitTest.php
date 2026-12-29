<?php

namespace EasyApiTests\Tests\Unit\Crud;

use EasyApiTests\Core\ApiOutput;
use EasyApiTests\Crud\GetListTestTrait;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;

class GetListTestTraitTest extends TestCase
{
    public function testPublicEntryPointsDelegateWithExactFilenamesAndPagination(): void
    {
        $harness = new GetListTestTraitHarness('harness');

        $harness->testGet();
        $harness->testGetAll();
        $harness->testGetPageLimit();
        $harness->testGetWithoutAuthentication();
        $harness->testGetWithoutRight();

        $this->assertSame([
            ['doTestGetListPaginate', ['nominalCase.json', 1, 10]],
            ['doTestGetList', ['getAll.json']],
            ['doTestGetListPaginate', ['page2Limit3.json', 2, 3]],
            ['doTestGetWithoutAuthentication', []],
            ['doTestGetWithoutRight', []],
        ], $harness->calls);
    }

    public function testInitExecuteSetupOnAllTestDisablesSetup(): void
    {
        GetListTestTraitHarness::$executeSetupOnAllTest = true;

        GetListTestTraitHarness::proxyInitExecuteSetupOnAllTest();

        $this->assertFalse(GetListTestTraitHarness::$executeSetupOnAllTest);
    }
}

class GetListTestTraitHarness extends TestCase
{
    use GetListTestTrait;

    public static ?bool $executeSetupOnAllTest = null;
    public array $calls = [];

    protected function doTestGetList(string $filename, array $params = [], ?string $userLogin = null): ApiOutput
    {
        $this->calls[] = [__FUNCTION__, \func_get_args()];

        return new ApiOutput(new Response());
    }

    protected function doTestGetListPaginate(string $filename, ?int $page = null, ?int $limit = null, array $params = [], ?string $userLogin = null): ?ApiOutput
    {
        $this->calls[] = [__FUNCTION__, \func_get_args()];

        return new ApiOutput(new Response());
    }

    protected function doTestGetWithoutAuthentication(): ApiOutput
    {
        $this->calls[] = [__FUNCTION__, \func_get_args()];

        return new ApiOutput(new Response());
    }

    protected function doTestGetWithoutRight(?string $userLogin = null): ApiOutput
    {
        $this->calls[] = [__FUNCTION__, \func_get_args()];

        return new ApiOutput(new Response());
    }

    public static function proxyInitExecuteSetupOnAllTest(): void
    {
        static::initExecuteSetupOnAllTest();
    }
}
