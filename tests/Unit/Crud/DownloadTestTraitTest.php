<?php

namespace EasyApiTests\Tests\Unit\Crud;

use EasyApiTests\Crud\DownloadTestTrait;
use PHPUnit\Framework\TestCase;

class DownloadTestTraitTest extends TestCase
{
    protected function setUp(): void
    {
        DownloadTestTraitHarness::$downloadRouteCalls = [];
    }

    public function testPublicEntryPointsDelegateWithExactArguments(): void
    {
        $harness = new DownloadTestTraitHarness('harness');

        $harness->testDownload();
        $harness->testGetNotFound();
        $harness->testGetWithoutAuthentication();
        $harness->testGetWithoutRight();

        $this->assertSame([
            ['doTestDownload', []],
            ['doTestGetNotFound', []],
            ['doTestGetWithoutAuthentication', []],
            ['doTestGetWithoutRight', []],
        ], $harness->calls);
    }

    public function testGetRouteNameDelegatesToDownloadRouteName(): void
    {
        $this->assertSame('article_download', DownloadTestTraitHarness::proxyGetGetRouteName());
        $this->assertSame([[]], DownloadTestTraitHarness::$downloadRouteCalls);
    }

    public function testInitExecuteSetupOnAllTestDisablesSetup(): void
    {
        DownloadTestTraitHarness::$executeSetupOnAllTest = true;

        DownloadTestTraitHarness::proxyInitExecuteSetupOnAllTest();

        $this->assertFalse(DownloadTestTraitHarness::$executeSetupOnAllTest);
    }
}

class DownloadTestTraitHarness extends TestCase
{
    use DownloadTestTrait;

    public static ?bool $executeSetupOnAllTest = null;
    public static array $downloadRouteCalls = [];
    public array $calls = [];

    protected static function getDownloadRouteName(): string
    {
        self::$downloadRouteCalls[] = \func_get_args();

        return 'article_download';
    }

    public static function proxyGetGetRouteName(): string
    {
        return static::getGetRouteName();
    }

    public function doTestDownload(?string $id = null, ?string $filename = null, ?string $folder = null, ?string $userLogin = null): void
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
