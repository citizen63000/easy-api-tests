<?php

namespace EasyApiTests\Tests\Unit\Crud\Functions;

use EasyApiTests\Core\ApiOutput;
use EasyApiTests\Core\ApiTestAssertionsTrait;
use EasyApiTests\Crud\Functions\DeleteTestFunctionsTrait;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;

class DeleteTestFunctionsTraitTest extends TestCase
{
    use ApiTestAssertionsTrait;
    use DeleteTestFunctionsTrait;

    protected const string baseRouteName = 'test_entity';
    protected const string entityClass = 'App\Entity\TestEntity';
    protected const string identifier = 'id';
    protected const string defaultEntityId = '123';
    protected const string USER_NORULES_TEST_USERNAME = 'test_user_no_rules';

    protected static string $errorPrefix = '';

    private static array $responses = [];
    private static array $requests = [];

    protected function setUp(): void
    {
        self::$responses = [];
        self::$requests = [];
    }

    protected function tearDown(): void
    {
        self::assertSame([], self::$responses, 'Not all queued responses were consumed.');
    }

    public function testDoTestDeleteRunsDefaultListDeleteGetListSequence(): void
    {
        $this->queueListResponse('3');
        $this->queueEmptyResponse(Response::HTTP_NO_CONTENT);
        $this->queueJsonResponse(
            ['errors' => [self::getErrorMessageEntityNotFound()]],
            Response::HTTP_NOT_FOUND
        );
        $this->queueListResponse('2');

        $this->doTestDelete();

        self::assertSame([
            $this->expectedRequest('GET', ['name' => 'test_entity_list', 'params' => []]),
            $this->expectedRequest('DELETE', ['name' => 'test_entity_delete', 'params' => ['id' => '123']]),
            $this->expectedRequest('GET', ['name' => 'test_entity_get', 'params' => ['id' => '123']]),
            $this->expectedRequest('GET', ['name' => 'test_entity_list', 'params' => []]),
        ], self::$requests);
    }

    public function testDoTestGenericDeleteMergesParamsAndUsesCustomLogin(): void
    {
        $this->queueListResponse('5');
        $this->queueEmptyResponse(Response::HTTP_NO_CONTENT);
        $this->queueJsonResponse(
            ['errors' => [self::getErrorMessageEntityNotFound()]],
            Response::HTTP_NOT_FOUND
        );
        $this->queueListResponse('4');

        $this->doTestGenericDelete(
            ['id' => 'abc', 'tenant' => 'acme'],
            ['force' => true, 'tenant' => 'ignored'],
            'alice'
        );

        self::assertSame([
            $this->expectedRequest('GET', ['name' => 'test_entity_list', 'params' => []], 'alice'),
            $this->expectedRequest('DELETE', [
                'name' => 'test_entity_delete',
                'params' => ['id' => 'abc', 'tenant' => 'acme', 'force' => true],
            ], 'alice'),
            $this->expectedRequest('GET', [
                'name' => 'test_entity_get',
                'params' => ['id' => 'abc', 'tenant' => 'acme'],
            ], 'alice'),
            $this->expectedRequest('GET', ['name' => 'test_entity_list', 'params' => []], 'alice'),
        ], self::$requests);
    }

    public function testDoTestDeleteNotFoundAndGenericVariantAssertProblem(): void
    {
        $this->queueJsonResponse(
            ['errors' => [self::getErrorMessageEntityNotFound()]],
            Response::HTTP_NOT_FOUND
        );
        $this->queueJsonResponse(
            ['errors' => [self::getErrorMessageEntityNotFound()]],
            Response::HTTP_NOT_FOUND
        );

        $this->doTestDeleteNotFound('missing', 'alice');
        $this->doTestGenericDeleteNotFound(['uuid' => 'missing-uuid']);

        self::assertSame([
            $this->expectedRequest('DELETE', [
                'name' => 'test_entity_delete',
                'params' => ['id' => 'missing'],
            ], 'alice'),
            $this->expectedRequest('DELETE', [
                'name' => 'test_entity_delete',
                'params' => ['uuid' => 'missing-uuid'],
            ]),
        ], self::$requests);
    }

    public function testDoTestDeleteWithoutAuthenticationUsesDefaultAndCustomParams(): void
    {
        $this->queueJsonResponse(['errors' => [self::getErrorMessageJwtNotFound()]], Response::HTTP_UNAUTHORIZED);
        $this->queueJsonResponse(['errors' => [self::getErrorMessageJwtNotFound()]], Response::HTTP_UNAUTHORIZED);

        $this->doTestDeleteWithoutAuthentication();
        $this->doTestGenericDeleteWithoutAuthentication(['id' => '456', 'force' => true]);

        self::assertSame([
            $this->expectedRequest('DELETE', [
                'name' => 'test_entity_delete',
                'params' => ['id' => '123'],
            ], null, false),
            $this->expectedRequest('DELETE', [
                'name' => 'test_entity_delete',
                'params' => ['id' => '456', 'force' => true],
            ], null, false),
        ], self::$requests);
    }

    public function testDoTestDeleteWithoutRightUsesDefaultAndCustomLogins(): void
    {
        $this->queueJsonResponse(['errors' => [self::getErrorMessageRestrictedAccess()]], Response::HTTP_FORBIDDEN);
        $this->queueJsonResponse(['errors' => [self::getErrorMessageRestrictedAccess()]], Response::HTTP_FORBIDDEN);

        $this->doTestDeleteWithoutRight();
        $this->doTestGenericDeleteWithoutRight(['uuid' => 'abc'], 'alice');

        self::assertSame([
            $this->expectedRequest('DELETE', [
                'name' => 'test_entity_delete',
                'params' => ['id' => '123'],
            ], 'test_user_no_rules'),
            $this->expectedRequest('DELETE', [
                'name' => 'test_entity_delete',
                'params' => ['uuid' => 'abc'],
            ], 'alice'),
        ], self::$requests);
    }

    private function expectedRequest(
        string $method,
        array $route,
        ?string $login = null,
        bool $authenticated = true,
    ): array {
        return [
            'method' => $method,
            'route' => $route,
            'login' => $login,
            'data' => null,
            'authenticated' => $authenticated,
        ];
    }

    private function queueListResponse(string $total): void
    {
        $this->queueJsonResponse([], Response::HTTP_OK, ['X-Total-Results' => $total]);
    }

    private function queueJsonResponse(array $data, int $statusCode, array $headers = []): void
    {
        $response = new Response(json_encode($data, JSON_THROW_ON_ERROR), $statusCode, $headers);
        self::$responses[] = new ApiOutput($response, 'application/json');
    }

    private function queueEmptyResponse(int $statusCode): void
    {
        self::$responses[] = new ApiOutput(new Response('', $statusCode), 'application/json');
    }

    protected static function httpGetWithLogin(array $route, ?string $userLogin): ApiOutput
    {
        return self::recordRequest('GET', $route, $userLogin, true);
    }

    protected static function httpDeleteWithLogin(array $route, ?string $userLogin): ApiOutput
    {
        return self::recordRequest('DELETE', $route, $userLogin, true);
    }

    protected static function httpDelete(array $route, bool $withAuthentication = true): ApiOutput
    {
        return self::recordRequest('DELETE', $route, null, $withAuthentication);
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
}
