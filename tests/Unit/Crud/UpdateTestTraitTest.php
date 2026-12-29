<?php

namespace EasyApiTests\Tests\Unit\Crud;

use EasyApiTests\Crud\UpdateTestTrait;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;

class UpdateTestTraitTest extends TestCase
{
    public function testPublicEntryPointsDelegateWithExactArguments(): void
    {
        $harness = new UpdateTestTraitHarness('harness');

        $harness->testPutExistingEntity();
        $harness->testPutUnexistingEntity();
        $harness->testPutWithoutAuthentication();
        $harness->testPutWithoutRight();

        $this->assertSame([
            ['doTestUpdate', ['entity-42', 'nominalCase.json']],
            ['doTestUpdateNotFound', ['missing-404']],
            ['doTestUpdateWithoutAuthentication', []],
            ['doTestUpdateWithoutRight', []],
        ], $harness->calls);
    }
}

class UpdateTestTraitHarness extends TestCase
{
    use UpdateTestTrait;

    protected const string defaultEntityId = 'entity-42';
    protected const string defaultEntityNotFoundId = 'missing-404';

    public array $calls = [];

    protected function doTestUpdate(?string $id = null, ?string $filename = '', array $params = [], ?string $userLogin = null, bool $doGetTest = true, int $expectedResponseCode = Response::HTTP_OK): void
    {
        $this->calls[] = [__FUNCTION__, \func_get_args()];
    }

    public function doTestUpdateNotFound(?string $id = null, array $params = [], ?string $userLogin = null): void
    {
        $this->calls[] = [__FUNCTION__, \func_get_args()];
    }

    protected function doTestUpdateWithoutAuthentication(?string $id = null, array $params = []): void
    {
        $this->calls[] = [__FUNCTION__, \func_get_args()];
    }

    protected function doTestUpdateWithoutRight(?string $id = null, array $params = [], ?string $userLogin = null): void
    {
        $this->calls[] = [__FUNCTION__, \func_get_args()];
    }
}
