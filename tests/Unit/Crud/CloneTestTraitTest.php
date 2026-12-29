<?php

namespace EasyApiTests\Tests\Unit\Crud;

use EasyApiTests\Crud\CloneTestTrait;
use PHPUnit\Framework\TestCase;

class CloneTestTraitTest extends TestCase
{
    public function testPublicEntryPointsDelegateWithExactArguments(): void
    {
        $harness = new CloneTestTraitHarness('harness');

        $harness->testClone();
        $harness->testCloneWithoutAuthentication();
        $harness->testCloneWithoutRights();

        $this->assertSame([
            ['doTestClone', []],
            ['doTestCloneWithoutAuthentication', []],
            ['doTestCloneWithoutRight', []],
        ], $harness->calls);
    }
}

class CloneTestTraitHarness extends TestCase
{
    use CloneTestTrait;

    public array $calls = [];

    protected function doTestClone(?string $id = null, string $filename = 'clone.json', array $params = [], bool $testGetAfterClone = true, ?string $userLogin = null): void
    {
        $this->calls[] = [__FUNCTION__, \func_get_args()];
    }

    protected function doTestCloneWithoutAuthentication(?string $id = null, array $params = []): void
    {
        $this->calls[] = [__FUNCTION__, \func_get_args()];
    }

    protected function doTestCloneWithoutRight(?string $id = null, array $params = [], ?string $userLogin = null): void
    {
        $this->calls[] = [__FUNCTION__, \func_get_args()];
    }
}
