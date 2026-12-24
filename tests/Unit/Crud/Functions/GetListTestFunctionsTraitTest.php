<?php

namespace EasyApiTests\Tests\Unit\Crud\Functions;

use EasyApiTests\Core\ApiOutput;
use EasyApiTests\Crud\Functions\GetListTestFunctionsTrait;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;

class GetListTestFunctionsTraitTest extends TestCase
{
    use GetListTestFunctionsTrait;

    protected const string baseRouteName = 'test_entity';
    protected const string entityClass = 'App\Entity\TestEntity';
    protected const string identifier = 'id';
    protected const bool strictComparison = true;

    public function testDoTestGetListMethodExists(): void
    {
        $this->assertTrue(method_exists($this, 'doTestGetList'));
    }

    public function testDoTestGetListPaginateMethodExists(): void
    {
        $this->assertTrue(method_exists($this, 'doTestGetListPaginate'));
    }

    public function testDoTestGetListFilteredMethodExists(): void
    {
        $this->assertTrue(method_exists($this, 'doTestGetListFiltered'));
    }

    public function testDoTestGetWithoutAuthenticationMethodExists(): void
    {
        $this->assertTrue(method_exists($this, 'doTestGetWithoutAuthentication'));
    }

    public function testDoTestGetWithoutRightMethodExists(): void
    {
        $this->assertTrue(method_exists($this, 'doTestGetWithoutRight'));
    }

    public function testGetListRouteName(): void
    {
        $this->assertSame('test_entity_list', static::getGetListRouteName());
    }

    public function testDoTestGetListPaginateBuildsPaginationParams(): void
    {
        $reflection = new \ReflectionMethod($this, 'doTestGetListPaginate');
        $params = $reflection->getParameters();

        $this->assertSame('filename', $params[0]->getName());
        $this->assertSame('page', $params[1]->getName());
        $this->assertSame('limit', $params[2]->getName());
        $this->assertSame('params', $params[3]->getName());
        $this->assertSame('userLogin', $params[4]->getName());

        $this->assertTrue($params[1]->isDefaultValueAvailable());
        $this->assertNull($params[1]->getDefaultValue());
        $this->assertTrue($params[2]->isDefaultValueAvailable());
        $this->assertNull($params[2]->getDefaultValue());
    }

    public function testDoTestGetListFilteredBuildsFilterParams(): void
    {
        $reflection = new \ReflectionMethod($this, 'doTestGetListFiltered');
        $params = $reflection->getParameters();

        $this->assertSame('filename', $params[0]->getName());
        $this->assertSame('page', $params[1]->getName());
        $this->assertSame('limit', $params[2]->getName());
        $this->assertSame('filters', $params[3]->getName());
        $this->assertSame('sort', $params[4]->getName());
        $this->assertSame('params', $params[5]->getName());
        $this->assertSame('userLogin', $params[6]->getName());
    }

    public function testTraitUsesCrudFunctionsTestTrait(): void
    {
        $traits = class_uses(GetListTestFunctionsTrait::class);
        $this->assertContains('EasyApiTests\Crud\Functions\CrudFunctionsTestTrait', $traits);
    }

    // Mock methods required by the trait
    protected static function httpGetWithLogin(array $route, ?string $userLogin): ApiOutput
    {
        $response = new Response(json_encode(['data' => []]), Response::HTTP_OK);
        return new ApiOutput($response, 'application/json');
    }

    protected static function httpGet(array $route, bool $withAuthentication = true): ApiOutput
    {
        $response = new Response(
            json_encode(['errors' => ['JWT token not found']]),
            Response::HTTP_UNAUTHORIZED
        );
        return new ApiOutput($response, 'application/json');
    }

    protected function getExpectedResponse(string $filename, string $type, array $result): array
    {
        return $result;
    }

    public static function assertAssessableContent(array $expected, array $actual): void
    {
        // Mock
    }

    public static function assertApiProblemError(ApiOutput $apiOutput, int $statusCode, array $errors): void
    {
        // Mock
    }

    protected static function getErrorMessageJwtNotFound(): string
    {
        return 'jwt_not_found';
    }

    protected static function getErrorMessageRestrictedAccess(): string
    {
        return 'restricted_access';
    }

    public const string USER_NORULES_TEST_USERNAME = '[API-TESTS-NO-RULES]';
}
