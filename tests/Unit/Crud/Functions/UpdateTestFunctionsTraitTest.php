<?php

namespace EasyApiTests\Tests\Unit\Crud\Functions;

use EasyApiCore\Util\ApiProblem;
use EasyApiTests\Core\ApiOutput;
use EasyApiTests\Core\ApiTestAssertionsTrait;
use EasyApiTests\Crud\Functions\UpdateTestFunctionsTrait;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;

abstract class UpdateTestFunctionsTraitHarness extends TestCase
{
    use ApiTestAssertionsTrait;
    use UpdateTestFunctionsTrait;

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
    protected static array $dataSentQueue = [];
    protected static array $dataSentCalls = [];
    protected static array $expectedResponseQueue = [];
    protected static array $expectedResponseCalls = [];

    protected function setUp(): void
    {
        $this->resetHarness();
    }

    protected function tearDown(): void
    {
        self::assertSame([], self::$responses, 'Not all queued responses were consumed.');
        self::assertSame([], self::$dataSentQueue, 'Not all queued request data was consumed.');
        self::assertSame([], self::$expectedResponseQueue, 'Not all queued expected responses were consumed.');
    }

    public function resetHarness(): void
    {
        self::$responses = [];
        self::$requests = [];
        self::$dataSentQueue = [];
        self::$dataSentCalls = [];
        self::$expectedResponseQueue = [];
        self::$expectedResponseCalls = [];
    }

    public function queueDataSent(array $data): void
    {
        self::$dataSentQueue[] = $data;
    }

    public function queueExpectedResponse(array $expected): void
    {
        self::$expectedResponseQueue[] = $expected;
    }

    public function queueJsonResponse(array $data, int $statusCode = Response::HTTP_OK): void
    {
        $response = new Response(json_encode($data, JSON_THROW_ON_ERROR), $statusCode);
        self::$responses[] = new ApiOutput($response, 'application/json');
    }

    public function queueEmptyResponse(int $statusCode): void
    {
        self::$responses[] = new ApiOutput(new Response('', $statusCode), 'application/json');
    }

    public function callDoTestUpdate(
        ?string $id = null,
        ?string $filename = '',
        array $params = [],
        ?string $userLogin = null,
        bool $doGetTest = true,
        int $expectedResponseCode = Response::HTTP_OK,
    ): void {
        $this->doTestUpdate($id, $filename, $params, $userLogin, $doGetTest, $expectedResponseCode);
    }

    public function callDoTestUpdateInvalid(
        ?string $id,
        string $filename,
        array $params,
        array $expectedErrors,
        int $expectedStatusCode = Response::HTTP_UNPROCESSABLE_ENTITY,
        ?string $userLogin = null,
    ): void {
        $this->doTestUpdateInvalid($id, $filename, $params, $expectedErrors, $expectedStatusCode, $userLogin);
    }

    public function callDoTestUpdateWithoutAuthentication(?string $id = null, array $params = []): void
    {
        $this->doTestUpdateWithoutAuthentication($id, $params);
    }

    public function callDoTestUpdateWithoutRight(
        ?string $id = null,
        array $params = [],
        ?string $userLogin = null,
    ): void {
        $this->doTestUpdateWithoutRight($id, $params, $userLogin);
    }

    public function callDoTestUpdateForbiddenAction(
        ?string $id = null,
        ?string $filename = null,
        array $params = [],
        ?string $userLogin = null,
        array $messages = [ApiProblem::FORBIDDEN],
        int $errorCode = Response::HTTP_FORBIDDEN,
    ): void {
        $this->doTestUpdateForbiddenAction($id, $filename, $params, $userLogin, $messages, $errorCode);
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

    protected static function httpPutWithLogin(array $route, ?string $userLogin, array $data = []): ApiOutput
    {
        return self::recordRequest('PUT', $route, $userLogin, $data, true);
    }

    protected static function httpPut(array $route, array $data = [], bool $withAuthentication = true): ApiOutput
    {
        return self::recordRequest('PUT', $route, null, $data, $withAuthentication);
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

    protected function expectedRequest(
        string $method,
        array $route,
        ?string $login = null,
        ?array $data = null,
        bool $authenticated = true,
    ): array {
        return [
            'method' => $method,
            'route' => $route,
            'login' => $login,
            'data' => $data,
            'authenticated' => $authenticated,
        ];
    }
}

class UpdateTestFunctionsTraitSubsetHarness extends UpdateTestFunctionsTraitHarness
{
    protected const bool strictComparison = false;
}

class UpdateTestFunctionsTraitTest extends UpdateTestFunctionsTraitHarness
{
    public function testDoTestUpdateReturns200AndFollowsGetWithDefaultIdStrictComparison(): void
    {
        $data = ['name' => 'updated'];
        $entity = ['id' => '123', 'name' => 'updated'];
        $this->queueDataSent($data);
        $this->queueJsonResponse($entity);
        $this->queueJsonResponse($entity);
        $this->queueExpectedResponse($entity);
        $this->queueExpectedResponse($entity);

        $this->callDoTestUpdate(null, 'update.json');

        self::assertSame([
            $this->expectedRequest('PUT', [
                'name' => 'test_entity_update',
                'params' => ['id' => '123'],
            ], null, $data),
            $this->expectedRequest('GET', [
                'name' => 'test_entity_get',
                'params' => ['id' => '123'],
            ]),
        ], self::$requests);
        self::assertSame([
            ['filename' => 'update.json', 'type' => 'Update', 'defaultContent' => null],
        ], self::$dataSentCalls);
        self::assertSame(['update.json', 'update.json'], array_column(self::$expectedResponseCalls, 'filename'));
        self::assertSame(['Update', 'Update'], array_column(self::$expectedResponseCalls, 'type'));
        self::assertSame([true, true], array_column(self::$expectedResponseCalls, 'dateProtection'));
    }

    public function testDoTestUpdateWithoutFollowUpGetUsesCustomIdParamsAndLogin(): void
    {
        $data = ['name' => 'custom'];
        $entity = ['id' => '456', 'name' => 'custom'];
        $this->queueDataSent($data);
        $this->queueJsonResponse($entity);
        $this->queueExpectedResponse($entity);

        $this->callDoTestUpdate('456', 'custom.json', ['tenant' => 'acme'], 'alice', false);

        self::assertSame([
            $this->expectedRequest('PUT', [
                'name' => 'test_entity_update',
                'params' => ['tenant' => 'acme', 'id' => '456'],
            ], 'alice', $data),
        ], self::$requests);
        self::assertCount(1, self::$expectedResponseCalls);
    }

    public function testDoTestUpdateSubsetComparisonAppliesToPutAndFollowUpGet(): void
    {
        $subset = new UpdateTestFunctionsTraitSubsetHarness('runTest');
        $subset->resetHarness();
        $data = ['name' => 'updated'];
        $subset->queueDataSent($data);
        $subset->queueJsonResponse(['id' => '456', 'name' => 'updated', 'extra' => true]);
        $subset->queueJsonResponse(['id' => '456', 'name' => 'updated', 'extra' => true]);
        $subset->queueExpectedResponse(['id' => '456', 'name' => 'updated']);
        $subset->queueExpectedResponse(['id' => '456', 'name' => 'updated']);

        $subset->callDoTestUpdate('456', 'subset.json', ['tenant' => 'acme'], 'bob');

        self::assertSame([
            $this->expectedRequest('PUT', [
                'name' => 'test_entity_update',
                'params' => ['tenant' => 'acme', 'id' => '456'],
            ], 'bob', $data),
            $this->expectedRequest('GET', [
                'name' => 'test_entity_get',
                'params' => ['id' => '456'],
            ], 'bob'),
        ], self::$requests);
        self::assertCount(2, self::$expectedResponseCalls);
    }

    public function testDoTestUpdateStrictComparisonRejectsAdditionalResponseFields(): void
    {
        $this->queueDataSent(['name' => 'updated']);
        $this->queueJsonResponse(['id' => '123', 'name' => 'updated', 'extra' => true]);
        $this->queueExpectedResponse(['id' => '123', 'name' => 'updated']);

        $this->expectException(ExpectationFailedException::class);

        $this->callDoTestUpdate(null, 'strict.json', [], null, false);
    }

    public function testDoTestUpdateAcceptsEmpty204ResponseWithoutFollowUpGet(): void
    {
        $data = ['name' => 'updated'];
        $this->queueDataSent($data);
        $this->queueEmptyResponse(Response::HTTP_NO_CONTENT);

        $this->callDoTestUpdate(
            null,
            'no-content.json',
            [],
            null,
            false,
            Response::HTTP_NO_CONTENT
        );

        self::assertSame([
            $this->expectedRequest('PUT', [
                'name' => 'test_entity_update',
                'params' => ['id' => '123'],
            ], null, $data),
        ], self::$requests);
        self::assertSame([], self::$expectedResponseCalls);
    }

    public function testDoTestUpdateInvalidSendsDataAndAssertsDefaultAndCustomErrors(): void
    {
        $this->queueDataSent(['name' => '']);
        $this->queueJsonResponse(['errors' => ['invalid_name']], Response::HTTP_UNPROCESSABLE_ENTITY);
        $this->queueDataSent(['name' => 'custom']);
        $this->queueJsonResponse(['errors' => ['custom_error']], Response::HTTP_BAD_REQUEST);

        $this->callDoTestUpdateInvalid(
            null,
            'invalid.json',
            ['tenant' => 'acme'],
            ['invalid_name'],
            Response::HTTP_UNPROCESSABLE_ENTITY,
            'alice'
        );
        $this->callDoTestUpdateInvalid(
            '456',
            'custom-invalid.json',
            [],
            ['custom_error'],
            Response::HTTP_BAD_REQUEST,
            'bob'
        );

        self::assertSame([
            $this->expectedRequest('PUT', [
                'name' => 'test_entity_update',
                'params' => ['tenant' => 'acme', 'id' => '123'],
            ], 'alice', ['name' => '']),
            $this->expectedRequest('PUT', [
                'name' => 'test_entity_update',
                'params' => ['id' => '456'],
            ], 'bob', ['name' => 'custom']),
        ], self::$requests);
        self::assertSame(
            ['invalid.json', 'custom-invalid.json'],
            array_column(self::$dataSentCalls, 'filename')
        );
        self::assertSame(['Update', 'Update'], array_column(self::$dataSentCalls, 'type'));
    }

    public function testDoTestUpdateNotFoundUsesDefaultAndCustomIds(): void
    {
        $this->queueJsonResponse(
            ['errors' => [self::getErrorMessageEntityNotFound()]],
            Response::HTTP_NOT_FOUND
        );
        $this->queueJsonResponse(
            ['errors' => [self::getErrorMessageEntityNotFound()]],
            Response::HTTP_NOT_FOUND
        );

        $this->doTestUpdateNotFound();
        $this->doTestUpdateNotFound('missing-custom', ['tenant' => 'acme'], 'alice');

        self::assertSame([
            $this->expectedRequest('PUT', [
                'name' => 'test_entity_update',
                'params' => ['id' => 'missing'],
            ], null, []),
            $this->expectedRequest('PUT', [
                'name' => 'test_entity_update',
                'params' => ['tenant' => 'acme', 'id' => 'missing-custom'],
            ], 'alice', []),
        ], self::$requests);
    }

    public function testDoTestUpdateWithoutAuthenticationUsesDefaultAndCustomIds(): void
    {
        $this->queueJsonResponse(['errors' => [self::getErrorMessageJwtNotFound()]], Response::HTTP_UNAUTHORIZED);
        $this->queueJsonResponse(['errors' => [self::getErrorMessageJwtNotFound()]], Response::HTTP_UNAUTHORIZED);

        $this->callDoTestUpdateWithoutAuthentication();
        $this->callDoTestUpdateWithoutAuthentication('456', ['tenant' => 'acme']);

        self::assertSame([
            $this->expectedRequest('PUT', [
                'name' => 'test_entity_update',
                'params' => ['id' => '123'],
            ], null, [], false),
            $this->expectedRequest('PUT', [
                'name' => 'test_entity_update',
                'params' => ['tenant' => 'acme', 'id' => '456'],
            ], null, [], false),
        ], self::$requests);
    }

    public function testDoTestUpdateWithoutRightUsesDefaultAndCustomLogins(): void
    {
        $this->queueJsonResponse(['errors' => [self::getErrorMessageRestrictedAccess()]], Response::HTTP_FORBIDDEN);
        $this->queueJsonResponse(['errors' => [self::getErrorMessageRestrictedAccess()]], Response::HTTP_FORBIDDEN);

        $this->callDoTestUpdateWithoutRight();
        $this->callDoTestUpdateWithoutRight('456', ['tenant' => 'acme'], 'alice');

        self::assertSame([
            $this->expectedRequest('PUT', [
                'name' => 'test_entity_update',
                'params' => ['id' => '123'],
            ], 'test_user_no_rules', []),
            $this->expectedRequest('PUT', [
                'name' => 'test_entity_update',
                'params' => ['tenant' => 'acme', 'id' => '456'],
            ], 'alice', []),
        ], self::$requests);
    }

    public function testDoTestUpdateForbiddenActionSupportsDefaultsAndCustomError(): void
    {
        $this->queueJsonResponse(['errors' => [ApiProblem::FORBIDDEN]], Response::HTTP_FORBIDDEN);
        $this->queueDataSent(['name' => 'forbidden']);
        $this->queueJsonResponse(['errors' => ['custom.forbidden']], Response::HTTP_UNPROCESSABLE_ENTITY);

        $this->callDoTestUpdateForbiddenAction();
        $this->callDoTestUpdateForbiddenAction(
            '456',
            'forbidden.json',
            ['tenant' => 'acme'],
            'alice',
            ['custom.forbidden'],
            Response::HTTP_UNPROCESSABLE_ENTITY
        );

        self::assertSame([
            $this->expectedRequest('PUT', [
                'name' => 'test_entity_update',
                'params' => ['id' => '123'],
            ], null, []),
            $this->expectedRequest('PUT', [
                'name' => 'test_entity_update',
                'params' => ['tenant' => 'acme', 'id' => '456'],
            ], 'alice', ['name' => 'forbidden']),
        ], self::$requests);
        self::assertSame([
            ['filename' => 'forbidden.json', 'type' => 'Update', 'defaultContent' => null],
        ], self::$dataSentCalls);
    }
}
