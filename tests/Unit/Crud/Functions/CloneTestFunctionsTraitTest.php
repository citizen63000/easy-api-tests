<?php

namespace EasyApiTests\Tests\Unit\Crud\Functions;

use EasyApiTests\Core\ApiOutput;
use EasyApiTests\Crud\Functions\CloneTestFunctionsTrait;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;

class CloneTestFunctionsTraitTest extends TestCase
{
    use CloneTestFunctionsTrait;

    protected const string baseRouteName = 'test_entity';
    protected const string identifier = 'id';
    protected const string defaultEntityId = '123';
    protected const string USER_NORULES_TEST_USERNAME = 'test_user_no_rules';

    private static array $lastRoute = [];
    private static ?string $lastUserLogin = null;

    public function testTraitExists(): void
    {
        $this->assertTrue(trait_exists(CloneTestFunctionsTrait::class));
    }

    public function testTraitUsesCrudFunctionsTestTrait(): void
    {
        $traits = class_uses(CloneTestFunctionsTrait::class);
        $this->assertContains('EasyApiTests\Crud\Functions\CrudFunctionsTestTrait', $traits);
    }

    public function testMethodsExist(): void
    {
        $reflection = new \ReflectionClass(CloneTestFunctionsTrait::class);

        $methods = ['doTestClone', 'doTestCloneWithoutAuthentication', 'doTestCloneWithoutRight', 'doTestCloneForbiddenAction'];

        foreach ($methods as $method) {
            $this->assertTrue($reflection->hasMethod($method), "Method {$method} should exist");
        }
    }

    public function testDoTestCloneSignature(): void
    {
        $reflection = new \ReflectionMethod(CloneTestFunctionsTrait::class, 'doTestClone');
        $params = $reflection->getParameters();

        $this->assertSame('id', $params[0]->getName());
        $this->assertSame('filename', $params[1]->getName());
        $this->assertSame('params', $params[2]->getName());
        $this->assertSame('testGetAfterClone', $params[3]->getName());
        $this->assertSame('userLogin', $params[4]->getName());

        $this->assertNull($params[0]->getDefaultValue());
        $this->assertSame('clone.json', $params[1]->getDefaultValue());
        $this->assertSame([], $params[2]->getDefaultValue());
        $this->assertTrue($params[3]->getDefaultValue());
        $this->assertNull($params[4]->getDefaultValue());
    }

    public function testDoTestCloneForbiddenActionSignature(): void
    {
        $reflection = new \ReflectionMethod(CloneTestFunctionsTrait::class, 'doTestCloneForbiddenAction');
        $params = $reflection->getParameters();

        $this->assertSame('id', $params[0]->getName());
        $this->assertSame('params', $params[1]->getName());
        $this->assertSame('userLogin', $params[2]->getName());
        $this->assertSame('messages', $params[3]->getName());
        $this->assertSame('errorCode', $params[4]->getName());

        $this->assertNull($params[0]->getDefaultValue());
        $this->assertSame([], $params[1]->getDefaultValue());
        $this->assertNull($params[2]->getDefaultValue());
        $this->assertNull($params[3]->getDefaultValue());
    }

    public function testDoTestCloneWithoutAuthenticationUsesIdParameter(): void
    {
        $this->doTestCloneWithoutAuthentication('456', ['filter' => 'value']);

        $this->assertSame([
            'name' => 'test_entity_clone',
            'params' => ['filter' => 'value', 'id' => '456'],
        ], self::$lastRoute);

        $this->doTestCloneWithoutAuthentication();

        $this->assertSame([
            'name' => 'test_entity_clone',
            'params' => ['id' => '123'],
        ], self::$lastRoute);
    }

    public function testDoTestCloneWithoutRightUsesIdParameter(): void
    {
        $this->doTestCloneWithoutRight('456', ['filter' => 'value'], 'custom_user');

        $this->assertSame([
            'name' => 'test_entity_clone',
            'params' => ['filter' => 'value', 'id' => '456'],
        ], self::$lastRoute);
        $this->assertSame('custom_user', self::$lastUserLogin);

        $this->doTestCloneWithoutRight();

        $this->assertSame([
            'name' => 'test_entity_clone',
            'params' => ['id' => '123'],
        ], self::$lastRoute);
        $this->assertSame('test_user_no_rules', self::$lastUserLogin);
    }

    protected static function httpPost(array $route, array $data = [], bool $withAuthentication = true): ApiOutput
    {
        self::$lastRoute = $route;
        $response = new Response(json_encode(['errors' => ['JWT token not found']]), Response::HTTP_UNAUTHORIZED);

        return new ApiOutput($response, 'application/json');
    }

    protected static function httpPostWithLogin(array $route, ?string $userLogin, array $data = []): ApiOutput
    {
        self::$lastRoute = $route;
        self::$lastUserLogin = $userLogin;
        $response = new Response(json_encode(['errors' => ['Access denied']]), Response::HTTP_FORBIDDEN);

        return new ApiOutput($response, 'application/json');
    }

    protected static function assertApiProblemError(ApiOutput $apiOutput, int $statusCode, array $errors): void
    {
        static::assertSame($statusCode, $apiOutput->getStatusCode());
        $data = $apiOutput->getData();
        static::assertArrayHasKey('errors', $data);
        static::assertSame($errors, $data['errors']);
    }

    protected static function getErrorMessageJwtNotFound(): string
    {
        return 'JWT token not found';
    }

    protected static function getErrorMessageRestrictedAccess(): string
    {
        return 'Access denied';
    }
}
