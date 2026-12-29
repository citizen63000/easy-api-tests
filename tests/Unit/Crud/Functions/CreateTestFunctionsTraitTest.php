<?php

namespace EasyApiTests\Tests\Unit\Crud\Functions;

use EasyApiTests\Core\ApiOutput;
use EasyApiTests\Core\ApiTestAssertionsTrait;
use EasyApiTests\Crud\Functions\CreateTestFunctionsTrait;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;

class CreateTestFunctionsTraitTest extends TestCase
{
    use ApiTestAssertionsTrait;
    use CreateTestFunctionsTrait;

    protected const string baseRouteName = 'test_entity';
    protected const string entityClass = 'App\Entity\TestEntity';
    protected const string identifier = 'id';
    protected const bool strictComparison = true;
    protected const array assessableFunctions = ['assertId'];

    protected static array $additionalAssessableFunctions = [];
    protected static string $errorPrefix = '';

    private static array $responses = [];
    private static array $requests = [];
    private static array $dataSentQueue = [];
    private static array $dataSentCalls = [];
    private static array $expectedResponseQueue = [];
    private static array $expectedResponseCalls = [];

    protected function setUp(): void
    {
        self::$responses = [];
        self::$requests = [];
        self::$dataSentQueue = [];
        self::$dataSentCalls = [];
        self::$expectedResponseQueue = [];
        self::$expectedResponseCalls = [];
    }

    protected function tearDown(): void
    {
        self::assertSame([], self::$responses, 'Not all queued responses were consumed.');
        self::assertSame([], self::$dataSentQueue, 'Not all queued request data was consumed.');
        self::assertSame([], self::$expectedResponseQueue, 'Not all queued expected responses were consumed.');
    }

    public function testDoTestCreateFollowsGetWithRealCreatedIdAndDefaultArguments(): void
    {
        $this->queueDataSent(['name' => 'created']);
        $this->queueJsonResponse(['id' => 987654, 'name' => 'created'], Response::HTTP_CREATED);
        $this->queueJsonResponse(['id' => 987654, 'name' => 'created'], Response::HTTP_OK);
        $this->queueExpectedResponse(['id' => '\\assertId()', 'name' => 'created']);
        $this->queueExpectedResponse(['id' => '\\assertId()', 'name' => 'created']);

        $this->callDoTestCreate('create.json');

        self::assertSame([
            [
                'method' => 'POST',
                'route' => ['name' => 'test_entity_create', 'params' => []],
                'login' => null,
                'data' => ['name' => 'created'],
                'authenticated' => true,
            ],
            [
                'method' => 'GET',
                'route' => ['name' => 'test_entity_get', 'params' => ['id' => '987654']],
                'login' => null,
                'data' => null,
                'authenticated' => true,
            ],
        ], self::$requests);
        self::assertSame('987654', self::$requests[1]['route']['params']['id']);
        self::assertSame([
            ['filename' => 'create.json', 'type' => 'Create', 'defaultContent' => null],
        ], self::$dataSentCalls);
        self::assertSame(['create.json', 'create.json'], array_column(self::$expectedResponseCalls, 'filename'));
        self::assertSame(['Create', 'Create'], array_column(self::$expectedResponseCalls, 'type'));
        self::assertSame([true, true], array_column(self::$expectedResponseCalls, 'dateProtection'));
    }

    public function testDoTestCreateWithoutGetUsesCustomParamsAndLogin(): void
    {
        $this->queueDataSent(['name' => 'custom']);
        $this->queueJsonResponse(['id' => 456, 'name' => 'custom'], Response::HTTP_CREATED);
        $this->queueExpectedResponse(['id' => '\\assertId()', 'name' => 'custom']);

        $this->callDoTestCreate('custom.json', ['category' => 'test'], false, 'alice');

        self::assertSame([
            [
                'method' => 'POST',
                'route' => ['name' => 'test_entity_create', 'params' => ['category' => 'test']],
                'login' => 'alice',
                'data' => ['name' => 'custom'],
                'authenticated' => true,
            ],
        ], self::$requests);
        self::assertCount(1, self::$expectedResponseCalls);
    }

    public function testDoTestCreateInvalidSendsDataAndAssertsProblem(): void
    {
        $this->queueDataSent(['name' => '']);
        $this->queueJsonResponse(['errors' => ['invalid_name']], Response::HTTP_UNPROCESSABLE_ENTITY);

        $this->callDoTestCreateInvalid(
            'invalid.json',
            ['category' => 'test'],
            ['invalid_name'],
            Response::HTTP_UNPROCESSABLE_ENTITY,
            'alice'
        );

        self::assertSame([
            [
                'method' => 'POST',
                'route' => ['name' => 'test_entity_create', 'params' => ['category' => 'test']],
                'login' => 'alice',
                'data' => ['name' => ''],
                'authenticated' => true,
            ],
        ], self::$requests);
        self::assertSame('invalid.json', self::$dataSentCalls[0]['filename']);
        self::assertSame('Create', self::$dataSentCalls[0]['type']);
    }

    public function testDoTestCreateWithoutAuthenticationUsesDefaultAndCustomParams(): void
    {
        $this->queueJsonResponse(['errors' => [self::getErrorMessageJwtNotFound()]], Response::HTTP_UNAUTHORIZED);
        $this->queueJsonResponse(['errors' => [self::getErrorMessageJwtNotFound()]], Response::HTTP_UNAUTHORIZED);

        $this->callDoTestCreateWithoutAuthentication();
        $this->callDoTestCreateWithoutAuthentication(['category' => 'test']);

        self::assertSame([
            [
                'method' => 'POST',
                'route' => ['name' => 'test_entity_create', 'params' => []],
                'login' => null,
                'data' => [],
                'authenticated' => false,
            ],
            [
                'method' => 'POST',
                'route' => ['name' => 'test_entity_create', 'params' => ['category' => 'test']],
                'login' => null,
                'data' => [],
                'authenticated' => false,
            ],
        ], self::$requests);
    }

    public function testDoTestCreateWithoutRightUsesDefaultAndCustomLogins(): void
    {
        $this->queueJsonResponse(['errors' => [self::getErrorMessageRestrictedAccess()]], Response::HTTP_FORBIDDEN);
        $this->queueJsonResponse(['errors' => [self::getErrorMessageRestrictedAccess()]], Response::HTTP_FORBIDDEN);

        $this->callDoTestCreateWithoutRight();
        $this->callDoTestCreateWithoutRight(['category' => 'test'], 'alice');

        self::assertSame([
            [
                'method' => 'POST',
                'route' => ['name' => 'test_entity_create', 'params' => []],
                'login' => 'test_user_no_rules',
                'data' => [],
                'authenticated' => true,
            ],
            [
                'method' => 'POST',
                'route' => ['name' => 'test_entity_create', 'params' => ['category' => 'test']],
                'login' => 'alice',
                'data' => [],
                'authenticated' => true,
            ],
        ], self::$requests);
    }

    public function testDoTestCreateForbiddenActionSupportsDefaultsAndCustomError(): void
    {
        $this->queueJsonResponse(
            ['errors' => [self::getErrorMessageRestrictedAccess()]],
            Response::HTTP_UNPROCESSABLE_ENTITY
        );
        $this->queueDataSent(['name' => 'forbidden']);
        $this->queueJsonResponse(['errors' => ['custom.forbidden']], Response::HTTP_CONFLICT);

        $this->callDoTestCreateForbiddenAction();
        $this->callDoTestCreateForbiddenAction(
            'forbidden.json',
            ['category' => 'test'],
            'alice',
            ['custom.forbidden'],
            Response::HTTP_CONFLICT
        );

        self::assertSame([
            [
                'method' => 'POST',
                'route' => ['name' => 'test_entity_create', 'params' => []],
                'login' => null,
                'data' => [],
                'authenticated' => true,
            ],
            [
                'method' => 'POST',
                'route' => ['name' => 'test_entity_create', 'params' => ['category' => 'test']],
                'login' => 'alice',
                'data' => ['name' => 'forbidden'],
                'authenticated' => true,
            ],
        ], self::$requests);
        self::assertSame([
            ['filename' => 'forbidden.json', 'type' => 'Create', 'defaultContent' => null],
        ], self::$dataSentCalls);
    }

    public function callDoTestCreate(
        string $filename,
        array $params = [],
        bool $testGetAfterCreate = true,
        ?string $userLogin = null,
    ): void {
        $this->doTestCreate($filename, $params, $testGetAfterCreate, $userLogin);
    }

    public function callDoTestCreateInvalid(
        string $filename,
        array $params,
        array $expectedErrors,
        int $expectedStatusCode = Response::HTTP_UNPROCESSABLE_ENTITY,
        ?string $userLogin = null,
    ): void {
        $this->doTestCreateInvalid($filename, $params, $expectedErrors, $expectedStatusCode, $userLogin);
    }

    public function callDoTestCreateWithoutAuthentication(array $params = []): void
    {
        $this->doTestCreateWithoutAuthentication($params);
    }

    public function callDoTestCreateWithoutRight(array $params = [], ?string $userLogin = null): void
    {
        $this->doTestCreateWithoutRight($params, $userLogin);
    }

    public function callDoTestCreateForbiddenAction(
        ?string $filename = null,
        array $params = [],
        ?string $userLogin = null,
        array $messages = [],
        int $errorCode = Response::HTTP_UNPROCESSABLE_ENTITY,
    ): void {
        $this->doTestCreateForbiddenAction($filename, $params, $userLogin, $messages, $errorCode);
    }

    private function queueDataSent(array $data): void
    {
        self::$dataSentQueue[] = $data;
    }

    private function queueExpectedResponse(array $expected): void
    {
        self::$expectedResponseQueue[] = $expected;
    }

    private function queueJsonResponse(array $data, int $statusCode): void
    {
        $response = new Response(json_encode($data, JSON_THROW_ON_ERROR), $statusCode);
        self::$responses[] = new ApiOutput($response, 'application/json');
    }

    protected function getDataSent(string $filename, string $type, ?array $defaultContent = null): array
    {
        self::$dataSentCalls[] = [
            'filename' => $filename,
            'type' => $type,
            'defaultContent' => $defaultContent,
        ];
        self::assertNotEmpty(self::$dataSentQueue, 'Unexpected getDataSent call.');

        return array_shift(self::$dataSentQueue);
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

    protected static function httpPostWithLogin(array $route, ?string $userLogin, array $data = []): ApiOutput
    {
        return self::recordRequest('POST', $route, $userLogin, $data, true);
    }

    protected static function httpPost(array $route, array $data = [], bool $withAuthentication = true): ApiOutput
    {
        return self::recordRequest('POST', $route, null, $data, $withAuthentication);
    }

    protected static function httpGetWithLogin(array $route, ?string $userLogin): ApiOutput
    {
        return self::recordRequest('GET', $route, $userLogin, null, true);
    }

    private static function recordRequest(
        string $method,
        array $route,
        ?string $userLogin,
        ?array $data,
        bool $authenticated,
    ): ApiOutput {
        self::$requests[] = [
            'method' => $method,
            'route' => $route,
            'login' => $userLogin,
            'data' => $data,
            'authenticated' => $authenticated,
        ];
        self::assertNotEmpty(self::$responses, "Unexpected {$method} request.");

        return array_shift(self::$responses);
    }

    protected const string USER_NORULES_TEST_USERNAME = 'test_user_no_rules';
}
