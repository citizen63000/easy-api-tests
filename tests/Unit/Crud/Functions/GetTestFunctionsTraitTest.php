<?php

namespace EasyApiTests\Tests\Unit\Crud\Functions;

use EasyApiTests\Core\ApiOutput;
use EasyApiTests\Core\ApiTestAssertionsTrait;
use EasyApiTests\Crud\Functions\GetTestFunctionsTrait;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;

abstract class GetTestFunctionsTraitHarness extends TestCase
{
    use ApiTestAssertionsTrait;
    use GetTestFunctionsTrait;

    protected const string baseRouteName = 'test_entity';
    protected const string entityClass = 'App\Entity\TestEntity';
    protected const string identifier = 'id';
    protected const string defaultEntityId = '123';
    protected const string defaultEntityNotFoundId = 'missing';
    protected const string USER_NORULES_TEST_USERNAME = 'test_user_no_rules';
    protected const bool strictComparison = true;
    protected const array assessableFunctions = ['assertId'];

    protected static array $additionalAssessableFunctions = [];
    protected static string $errorPrefix = '';

    protected static array $responses = [];
    protected static array $requests = [];
    protected static array $expectedResponseQueue = [];
    protected static array $expectedResponseCalls = [];

    protected function setUp(): void
    {
        $this->resetHarness();
    }

    protected function tearDown(): void
    {
        self::assertSame([], self::$responses, 'Not all queued responses were consumed.');
        self::assertSame([], self::$expectedResponseQueue, 'Not all queued expected responses were consumed.');
    }

    public function resetHarness(): void
    {
        self::$responses = [];
        self::$requests = [];
        self::$expectedResponseQueue = [];
        self::$expectedResponseCalls = [];
    }

    public function queueJsonResponse(array $data, int $statusCode = Response::HTTP_OK): void
    {
        $response = new Response(json_encode($data, JSON_THROW_ON_ERROR), $statusCode);
        self::$responses[] = new ApiOutput($response, 'application/json');
    }

    public function queueExpectedResponse(array $expected): void
    {
        self::$expectedResponseQueue[] = $expected;
    }

    protected function getExpectedResponse(
        string $filename,
        string $type,
        array $result,
        bool $dateProtection = false,
    ): array {
        self::$expectedResponseCalls[] = [
            'filename' => $filename,
            'type' => $type,
            'result' => $result,
            'dateProtection' => $dateProtection,
        ];
        self::assertNotEmpty(self::$expectedResponseQueue, 'Unexpected getExpectedResponse call.');

        return array_shift(self::$expectedResponseQueue);
    }

    protected static function httpGetWithLogin(array $route, ?string $userLogin): ApiOutput
    {
        return self::recordRequest('GET', $route, $userLogin, true);
    }

    protected static function httpGet(array $route, bool $withAuthentication = true): ApiOutput
    {
        return self::recordRequest('GET', $route, null, $withAuthentication);
    }

    private static function recordRequest(
        string $method,
        array $route,
        ?string $userLogin,
        bool $authenticated,
    ): ApiOutput {
        self::$requests[] = [
            'method' => $method,
            'route' => $route,
            'login' => $userLogin,
            'data' => null,
            'authenticated' => $authenticated,
        ];
        self::assertNotEmpty(self::$responses, "Unexpected {$method} request.");

        return array_shift(self::$responses);
    }

    protected function expectedRequest(
        array $route,
        ?string $login = null,
        bool $authenticated = true,
    ): array {
        return [
            'method' => 'GET',
            'route' => $route,
            'login' => $login,
            'data' => null,
            'authenticated' => $authenticated,
        ];
    }
}

class GetTestFunctionsTraitSubsetHarness extends GetTestFunctionsTraitHarness
{
    protected const bool strictComparison = false;
}

class GetTestFunctionsTraitTest extends GetTestFunctionsTraitHarness
{
    public function testDoTestGetUsesDefaultIdFilenameAndLoginWithStrictComparison(): void
    {
        $entity = ['id' => '123', 'name' => 'test', 'nested' => ['value' => 1]];
        $this->queueJsonResponse($entity);
        $this->queueExpectedResponse($entity);

        $this->doTestGet();

        self::assertSame([
            $this->expectedRequest(['name' => 'test_entity_get', 'params' => ['id' => '123']]),
        ], self::$requests);
        self::assertSame([
            [
                'filename' => 'nominalCase.json',
                'type' => 'Get',
                'result' => $entity,
                'dateProtection' => false,
            ],
        ], self::$expectedResponseCalls);
    }

    public function testDoTestGenericGetUsesCustomParamsFilenameAndLogin(): void
    {
        $entity = ['uuid' => 'abc', 'name' => 'custom'];
        $this->queueJsonResponse($entity);
        $this->queueExpectedResponse($entity);

        $returnValue = $this->doTestGenericGet(
            ['uuid' => 'abc', 'filter' => 'active'],
            'custom.json',
            'alice'
        );

        self::assertNull($returnValue);
        self::assertSame([
            $this->expectedRequest([
                'name' => 'test_entity_get',
                'params' => ['uuid' => 'abc', 'filter' => 'active'],
            ], 'alice'),
        ], self::$requests);
        self::assertSame('custom.json', self::$expectedResponseCalls[0]['filename']);
        self::assertSame('Get', self::$expectedResponseCalls[0]['type']);
    }

    public function testStrictComparisonRejectsAdditionalResponseFields(): void
    {
        $this->queueJsonResponse(['id' => '123', 'name' => 'test', 'extra' => true]);
        $this->queueExpectedResponse(['id' => '123', 'name' => 'test']);

        $this->expectException(ExpectationFailedException::class);

        $this->doTestGet();
    }

    public function testSubsetComparisonAllowsAdditionalResponseFields(): void
    {
        $subset = new GetTestFunctionsTraitSubsetHarness('runTest');
        $subset->resetHarness();
        $subset->queueJsonResponse([
            'id' => '456',
            'name' => 'test',
            'extra' => true,
            'nested' => ['expected' => 1, 'extra' => 2],
        ]);
        $subset->queueExpectedResponse(['id' => '456', 'name' => 'test', 'nested' => ['expected' => 1]]);

        $subset->doTestGenericGet(['id' => '456'], 'subset.json', 'bob');

        self::assertSame([
            $this->expectedRequest(['name' => 'test_entity_get', 'params' => ['id' => '456']], 'bob'),
        ], self::$requests);
        self::assertSame('subset.json', self::$expectedResponseCalls[0]['filename']);
    }

    public function testDoTestGetNotFoundUsesDefaultAndCustomParams(): void
    {
        $this->queueJsonResponse(
            ['errors' => [self::getErrorMessageEntityNotFound()]],
            Response::HTTP_NOT_FOUND
        );
        $this->queueJsonResponse(
            ['errors' => [self::getErrorMessageEntityNotFound()]],
            Response::HTTP_NOT_FOUND
        );

        $this->doTestGetNotFound();
        $this->doTestGenericGetNotFound(['uuid' => 'missing-uuid'], 'alice');

        self::assertSame([
            $this->expectedRequest(['name' => 'test_entity_get', 'params' => ['id' => 'missing']]),
            $this->expectedRequest([
                'name' => 'test_entity_get',
                'params' => ['uuid' => 'missing-uuid'],
            ], 'alice'),
        ], self::$requests);
    }

    public function testDoTestGetWithoutAuthenticationUsesDefaultAndCustomParams(): void
    {
        $this->queueJsonResponse(['errors' => [self::getErrorMessageJwtNotFound()]], Response::HTTP_UNAUTHORIZED);
        $this->queueJsonResponse(['errors' => [self::getErrorMessageJwtNotFound()]], Response::HTTP_UNAUTHORIZED);

        $this->doTestGetWithoutAuthentication();
        $this->doTestGenericGetWithoutAuthentication(['uuid' => 'abc']);

        self::assertSame([
            $this->expectedRequest(['name' => 'test_entity_get', 'params' => ['id' => '123']], null, false),
            $this->expectedRequest(['name' => 'test_entity_get', 'params' => ['uuid' => 'abc']], null, false),
        ], self::$requests);
    }

    public function testDoTestGetWithoutRightUsesDefaultAndCustomLogins(): void
    {
        $this->queueJsonResponse(['errors' => [self::getErrorMessageRestrictedAccess()]], Response::HTTP_FORBIDDEN);
        $this->queueJsonResponse(['errors' => [self::getErrorMessageRestrictedAccess()]], Response::HTTP_FORBIDDEN);

        $this->doTestGetWithoutRight();
        $this->doTestGenericGetWithoutRight(['uuid' => 'abc'], 'alice');

        self::assertSame([
            $this->expectedRequest(
                ['name' => 'test_entity_get', 'params' => ['id' => '123']],
                'test_user_no_rules'
            ),
            $this->expectedRequest(['name' => 'test_entity_get', 'params' => ['uuid' => 'abc']], 'alice'),
        ], self::$requests);
    }
}
