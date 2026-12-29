<?php

namespace EasyApiTests\Tests\Unit\Crud\Functions;

use EasyApiTests\Core\ApiOutput;
use EasyApiTests\Core\ApiTestAssertionsTrait;
use EasyApiTests\Crud\Functions\GetListTestFunctionsTrait;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;

class GetListTestFunctionsTraitTest extends TestCase
{
    protected function setUp(): void
    {
        GetListTraitHarness::reset();
    }

    public function testDoTestGetListRequestsParamsAndReturnsApiOutput(): void
    {
        $harness = new GetListTraitHarness('getList');
        GetListTraitHarness::$responseData = [
            'items' => [['id' => 1, 'name' => 'Article']],
            'total' => 1,
        ];

        $apiOutput = $harness->getList('list.json', ['locale' => 'fr'], 'alice');

        self::assertInstanceOf(ApiOutput::class, $apiOutput);
        self::assertSame(GetListTraitHarness::$lastApiOutput, $apiOutput);
        self::assertSame(GetListTraitHarness::$responseData, $apiOutput->getData());
        self::assertSame([[
            'route' => [
                'name' => 'test_entity_list',
                'params' => ['locale' => 'fr'],
            ],
            'userLogin' => 'alice',
        ]], GetListTraitHarness::$httpGetWithLoginCalls);
        self::assertSame([[
            'filename' => 'list.json',
            'type' => 'GetList',
            'result' => GetListTraitHarness::$responseData,
        ]], GetListTraitHarness::$expectedResponseCalls);
        self::assertCount(1, GetListTraitHarness::$assessableContentCalls);
        self::assertSame([], GetListTraitHarness::$containsSubsetCalls);
    }

    public function testDoTestGetListPaginateMergesPageLimitAndParamsWithPaginationPrecedence(): void
    {
        $harness = new GetListTraitHarness('getListPaginate');

        $apiOutput = $harness->getListPaginate(
            'page.json',
            2,
            25,
            ['page' => 99, 'limit' => 100, 'filter' => 'active']
        );

        self::assertInstanceOf(ApiOutput::class, $apiOutput);
        self::assertSame(GetListTraitHarness::$lastApiOutput, $apiOutput);
        self::assertSame([
            'name' => 'test_entity_list',
            'params' => ['page' => 2, 'limit' => 25, 'filter' => 'active'],
        ], GetListTraitHarness::$httpGetWithLoginCalls[0]['route']);
        self::assertNull(GetListTraitHarness::$httpGetWithLoginCalls[0]['userLogin']);
    }

    public function testDoTestGetListFilteredMergesFiltersSortAndParams(): void
    {
        $harness = new GetListTraitHarness('getListFiltered');

        $apiOutput = $harness->getListFiltered(
            'filtered.json',
            3,
            10,
            ['status' => 'active'],
            'name',
            ['status' => 'ignored', 'sort' => 'ignored', 'extra' => 'kept', 'limit' => 999],
            'bob'
        );

        self::assertInstanceOf(ApiOutput::class, $apiOutput);
        self::assertSame(GetListTraitHarness::$lastApiOutput, $apiOutput);
        self::assertSame([
            'name' => 'test_entity_list',
            'params' => [
                'page' => 3,
                'limit' => 10,
                'status' => 'active',
                'sort' => 'name',
                'extra' => 'kept',
            ],
        ], GetListTraitHarness::$httpGetWithLoginCalls[0]['route']);
        self::assertSame('bob', GetListTraitHarness::$httpGetWithLoginCalls[0]['userLogin']);
        self::assertSame('filtered.json', GetListTraitHarness::$expectedResponseCalls[0]['filename']);
    }

    public function testStrictComparisonRejectsAdditionalResultFields(): void
    {
        $harness = new GetListTraitHarness('getList');
        GetListTraitHarness::$responseData = ['items' => [], 'total' => 0];
        GetListTraitHarness::$expectedResponse = ['items' => []];

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('Assert failed for file strict.json');

        $harness->getList('strict.json');
    }

    public function testSubsetComparisonAllowsAdditionalResultFieldsAndReturnsApiOutput(): void
    {
        $harness = new GetListSubsetTraitHarness('getList');
        GetListTraitHarness::$responseData = [
            'items' => [['id' => 1, 'name' => 'Article']],
            'total' => 1,
        ];
        GetListTraitHarness::$expectedResponse = ['items' => [['id' => 1]]];

        $apiOutput = $harness->getList('subset.json');

        self::assertSame(GetListTraitHarness::$lastApiOutput, $apiOutput);
        self::assertSame([[
            'expected' => ['items' => [['id' => 1]]],
            'actual' => GetListTraitHarness::$responseData,
            'message' => 'Assert failed for file subset.json',
        ]], GetListTraitHarness::$containsSubsetCalls);
        self::assertSame(GetListTraitHarness::$responseData, $apiOutput->getData());
    }

    public function testDoTestGetWithoutAuthenticationChecks401AndReturnsApiOutput(): void
    {
        $harness = new GetListTraitHarness('getWithoutAuthentication');
        GetListTraitHarness::$responseStatus = Response::HTTP_UNAUTHORIZED;
        GetListTraitHarness::$responseData = ['errors' => ['jwt_not_found']];

        $apiOutput = $harness->getWithoutAuthentication();

        self::assertSame(GetListTraitHarness::$lastApiOutput, $apiOutput);
        self::assertSame(Response::HTTP_UNAUTHORIZED, $apiOutput->getStatusCode());
        self::assertSame([[
            'route' => ['name' => 'test_entity_list', 'params' => []],
            'withAuthentication' => false,
        ]], GetListTraitHarness::$httpGetCalls);
        self::assertSame([[
            'statusCode' => Response::HTTP_UNAUTHORIZED,
            'errors' => ['jwt_not_found'],
        ]], GetListTraitHarness::$apiProblemErrorCalls);
    }

    public function testDoTestGetWithoutRightUsesDefaultAndCustomLoginsAndChecks403(): void
    {
        $harness = new GetListTraitHarness('getWithoutRight');
        GetListTraitHarness::$responseStatus = Response::HTTP_FORBIDDEN;
        GetListTraitHarness::$responseData = ['errors' => ['restricted_access']];

        $defaultOutput = $harness->getWithoutRight();
        $customOutput = $harness->getWithoutRight('alice');

        self::assertSame(Response::HTTP_FORBIDDEN, $defaultOutput->getStatusCode());
        self::assertSame(GetListTraitHarness::$lastApiOutput, $customOutput);
        self::assertNotSame($defaultOutput, $customOutput);
        self::assertSame(
            [GetListTraitHarness::USER_NORULES_TEST_USERNAME, 'alice'],
            array_column(GetListTraitHarness::$httpGetWithLoginCalls, 'userLogin')
        );
        self::assertSame([
            ['name' => 'test_entity_list', 'params' => []],
            ['name' => 'test_entity_list', 'params' => []],
        ], array_column(GetListTraitHarness::$httpGetWithLoginCalls, 'route'));
        self::assertSame([
            ['statusCode' => Response::HTTP_FORBIDDEN, 'errors' => ['restricted_access']],
            ['statusCode' => Response::HTTP_FORBIDDEN, 'errors' => ['restricted_access']],
        ], GetListTraitHarness::$apiProblemErrorCalls);
    }
}

class GetListTraitHarness extends TestCase
{
    use GetListTestFunctionsTrait;
    use ApiTestAssertionsTrait {
        assertAssessableContent as private assertAssessableContentImplementation;
        assertContainsSubset as private assertContainsSubsetImplementation;
        assertApiProblemError as private assertApiProblemErrorImplementation;
    }

    protected const string baseRouteName = 'test_entity';
    protected const array assessableFunctions = [];
    protected const bool strictComparison = true;
    public const string USER_NORULES_TEST_USERNAME = 'no-rules';

    protected static array $additionalAssessableFunctions = [];
    protected static string $errorPrefix = '';
    private static int $assessableContentDepth = 0;

    public static array $httpGetWithLoginCalls = [];
    public static array $httpGetCalls = [];
    public static array $expectedResponseCalls = [];
    public static array $assessableContentCalls = [];
    public static array $containsSubsetCalls = [];
    public static array $apiProblemErrorCalls = [];
    public static array $responseData = [];
    public static ?array $expectedResponse = null;
    public static int $responseStatus = Response::HTTP_OK;
    public static ?ApiOutput $lastApiOutput = null;

    public static function reset(): void
    {
        self::$httpGetWithLoginCalls = [];
        self::$httpGetCalls = [];
        self::$expectedResponseCalls = [];
        self::$assessableContentCalls = [];
        self::$containsSubsetCalls = [];
        self::$apiProblemErrorCalls = [];
        self::$responseData = ['items' => [], 'total' => 0];
        self::$expectedResponse = null;
        self::$responseStatus = Response::HTTP_OK;
        self::$lastApiOutput = null;
        self::$assessableContentDepth = 0;
        self::$additionalAssessableFunctions = [];
    }

    public function getList(string $filename, array $params = [], ?string $userLogin = null): ApiOutput
    {
        return $this->doTestGetList($filename, $params, $userLogin);
    }

    public function getListPaginate(
        string $filename,
        ?int $page = null,
        ?int $limit = null,
        array $params = [],
        ?string $userLogin = null,
    ): ?ApiOutput {
        return $this->doTestGetListPaginate($filename, $page, $limit, $params, $userLogin);
    }

    public function getListFiltered(
        string $filename,
        ?int $page = null,
        ?int $limit = null,
        array $filters = [],
        ?string $sort = null,
        array $params = [],
        ?string $userLogin = null,
    ): ApiOutput {
        return $this->doTestGetListFiltered($filename, $page, $limit, $filters, $sort, $params, $userLogin);
    }

    public function getWithoutAuthentication(): ApiOutput
    {
        return $this->doTestGetWithoutAuthentication();
    }

    public function getWithoutRight(?string $userLogin = null): ApiOutput
    {
        return $this->doTestGetWithoutRight($userLogin);
    }

    protected static function httpGetWithLogin(array $route, ?string $userLogin): ApiOutput
    {
        self::$httpGetWithLoginCalls[] = ['route' => $route, 'userLogin' => $userLogin];

        return self::createApiOutput();
    }

    protected static function httpGet(array $route, bool $withAuthentication = true): ApiOutput
    {
        self::$httpGetCalls[] = ['route' => $route, 'withAuthentication' => $withAuthentication];

        return self::createApiOutput();
    }

    private static function createApiOutput(): ApiOutput
    {
        $response = new Response(
            json_encode(self::$responseData, JSON_THROW_ON_ERROR),
            self::$responseStatus
        );
        self::$lastApiOutput = new ApiOutput($response, 'application/json');

        return self::$lastApiOutput;
    }

    protected function getExpectedResponse(string $filename, string $type, array $result, bool $dateProtection = false): array
    {
        self::$expectedResponseCalls[] = ['filename' => $filename, 'type' => $type, 'result' => $result];

        return self::$expectedResponse ?? $result;
    }

    protected static function assertAssessableContent(array &$expected, array &$result): void
    {
        if (0 === self::$assessableContentDepth) {
            self::$assessableContentCalls[] = ['expected' => $expected, 'actual' => $result];
        }

        ++self::$assessableContentDepth;
        try {
            self::assertAssessableContentImplementation($expected, $result);
        } finally {
            --self::$assessableContentDepth;
        }
    }

    public static function assertContainsSubset(array $expected, array $actual, string $message = ''): void
    {
        self::$containsSubsetCalls[] = ['expected' => $expected, 'actual' => $actual, 'message' => $message];
        self::assertContainsSubsetImplementation($expected, $actual, $message);
    }

    protected static function assertApiProblemError(ApiOutput $apiOutput, int $expectedStatus, array $messages): void
    {
        self::$apiProblemErrorCalls[] = ['statusCode' => $expectedStatus, 'errors' => $messages];
        self::assertApiProblemErrorImplementation($apiOutput, $expectedStatus, $messages);
    }

    protected static function getErrorMessageJwtNotFound(): string
    {
        return 'jwt_not_found';
    }

    protected static function getErrorMessageRestrictedAccess(): string
    {
        return 'restricted_access';
    }
}

class GetListSubsetTraitHarness extends GetListTraitHarness
{
    protected const bool strictComparison = false;
}
