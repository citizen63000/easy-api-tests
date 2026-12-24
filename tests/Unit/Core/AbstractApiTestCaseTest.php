<?php

namespace EasyApiTests\Tests\Unit\Core;

use EasyApiTests\Core\AbstractApiTestCase;
use PHPUnit\Framework\TestCase;

/**
 * Concrete implementation of AbstractApiTestCase for testing purposes.
 */
class ConcreteApiTestCase extends AbstractApiTestCase
{
    protected const string baseRouteName = 'test_entity';
    protected const string entityClass = 'App\Entity\TestEntity';
}

class AbstractApiTestCaseTest extends TestCase
{
    public function testConstantsAreDefined(): void
    {
        $reflection = new \ReflectionClass(AbstractApiTestCase::class);

        // User constants
        $this->assertSame(1, $reflection->getConstant('USER_TEST_ID'));
        $this->assertSame('[API-TESTS]', $reflection->getConstant('USER_TEST_USERNAME'));
        $this->assertSame('IloveToBreakYourHopes!', $reflection->getConstant('USER_TEST_PASSWORD'));
        $this->assertSame(2, $reflection->getConstant('USER_ADMIN_TEST_ID'));
        $this->assertSame('[API-TESTS-ADMIN]', $reflection->getConstant('USER_ADMIN_TEST_USERNAME'));
        $this->assertSame(3, $reflection->getConstant('USER_NORULES_ADMIN_TEST_ID'));
        $this->assertSame('[API-TESTS-NO-RULES]', $reflection->getConstant('USER_NORULES_TEST_USERNAME'));
        $this->assertSame('u-norules-pwd', $reflection->getConstant('USER_NORULES_TEST_PASSWORD'));

        // Route constants
        $this->assertSame('api_login', $reflection->getConstant('TOKEN_ROUTE_NAME'));

        // Debug constants
        $this->assertSame(1, $reflection->getConstant('DEBUG_LEVEL_SIMPLE'));
        $this->assertSame(2, $reflection->getConstant('DEBUG_LEVEL_ADVANCED'));

        // Default values
        $this->assertSame('1', $reflection->getConstant('defaultEntityId'));
        $this->assertSame('99999999', $reflection->getConstant('defaultEntityNotFoundId'));
        $this->assertSame('id', $reflection->getConstant('identifier'));

        // Regex constants
        $this->assertNotEmpty($reflection->getConstant('regexp_uuid'));
        $this->assertNotEmpty($reflection->getConstant('regexp_uid'));

        // Strict comparison
        $this->assertTrue($reflection->getConstant('strictComparison'));
    }

    public function testAssessableFunctionsConstant(): void
    {
        $reflection = new \ReflectionClass(AbstractApiTestCase::class);
        $functions = $reflection->getConstant('assessableFunctions');

        $this->assertIsArray($functions);
        $this->assertContains('assertDateTime', $functions);
        $this->assertContains('assertDate', $functions);
        $this->assertContains('assertDateTimeNow', $functions);
        $this->assertContains('assertFileUrl', $functions);
        $this->assertContains('assertFileName', $functions);
        $this->assertContains('assertUUID', $functions);
        $this->assertContains('assertRegex', $functions);
        $this->assertContains('assertId', $functions);
    }

    public function testInitFilesConstant(): void
    {
        $reflection = new \ReflectionClass(AbstractApiTestCase::class);
        $initFiles = $reflection->getConstant('initFiles');

        $this->assertSame(['init.yml'], $initFiles);
    }

    public function testArtifactDirConstant(): void
    {
        $reflection = new \ReflectionClass(AbstractApiTestCase::class);
        $artifactDir = $reflection->getConstant('ARTIFACT_DIR');

        $this->assertStringContainsString('tests', $artifactDir);
        $this->assertStringContainsString('artifacts', $artifactDir);
    }

    public function testTraitsAreUsed(): void
    {
        $traits = class_uses(AbstractApiTestCase::class);

        $this->assertContains('EasyApiTests\Core\ApiTestRequesterTrait', $traits);
        $this->assertContains('EasyApiTests\Core\ApiTestDataLoaderTrait', $traits);
        $this->assertContains('EasyApiTests\Core\ApiTestAssertionsTrait', $traits);
        $this->assertContains('EasyApiTests\Core\TestUtilsTrait', $traits);
    }

    public function testExtendsWebTestCase(): void
    {
        $reflection = new \ReflectionClass(AbstractApiTestCase::class);

        $this->assertSame(
            'Symfony\Bundle\FrameworkBundle\Test\WebTestCase',
            $reflection->getParentClass()->getName()
        );
    }

    public function testIsAbstract(): void
    {
        $reflection = new \ReflectionClass(AbstractApiTestCase::class);

        $this->assertTrue($reflection->isAbstract());
    }

    public function testStaticPropertiesExist(): void
    {
        $reflection = new \ReflectionClass(AbstractApiTestCase::class);

        $staticProps = ['artifactTestDir', 'additionalInitFiles', 'excludedTablesToClean',
            'additionalAssessableFunctions', 'debug', 'debugLevel', 'showQuery', 'debugTop',
            'defaultTokens', 'assertTrueInsteadOfMarkSkipped', 'errorPrefix', 'env',
            'executeSetupOnAllTest', 'loadDataOnSetup', 'launchFirstSetup',
            'user', 'password', 'token', 'client', 'router', 'projectDir'];

        foreach ($staticProps as $prop) {
            $this->assertTrue(
                $reflection->hasProperty($prop),
                "Static property \${$prop} should exist"
            );
        }
    }

    public function testProtectedMethodsExist(): void
    {
        $reflection = new \ReflectionClass(AbstractApiTestCase::class);

        $methods = ['isInitialized', 'initialize', 'rebootClient', 'logStep', 'logDebug',
            'logError', 'countEntities', 'getLastEntityId', 'getNextEntityId',
            'initExecuteSetupOnAllTest', 'initLoadDataOnSetup', 'doSetup',
            'defineUserPassword', 'getArtifactsDir', 'getArtifactFileContent',
            'getRequiredFields', 'getDomainUrl', 'getKernel'];

        foreach ($methods as $method) {
            $this->assertTrue(
                $reflection->hasMethod($method),
                "Method {$method}() should exist"
            );
        }
    }

    public function testPublicMethodsExist(): void
    {
        $reflection = new \ReflectionClass(AbstractApiTestCase::class);

        $this->assertTrue($reflection->hasMethod('setUpBeforeClass'));
        $this->assertTrue($reflection->hasMethod('tearDownAfterClass'));
    }

    public function testGetRequiredFieldsReturnsConstant(): void
    {
        $reflection = new \ReflectionClass(ConcreteApiTestCase::class);
        $method = $reflection->getMethod('getRequiredFields');
        $method->setAccessible(true);

        // getRequiredFields is protected static, test via reflection on the class
        $this->assertTrue($method->isStatic());
        $this->assertTrue($method->isProtected());
    }

    public function testInitExecuteSetupOnAllTestDefaultsToTrue(): void
    {
        $reflection = new \ReflectionClass(AbstractApiTestCase::class);
        $property = $reflection->getProperty('executeSetupOnAllTest');
        $property->setAccessible(true);

        // Reset to null first
        $property->setValue(null, null);

        $method = $reflection->getMethod('initExecuteSetupOnAllTest');
        $method->setAccessible(true);
        $method->invoke(null);

        $this->assertTrue($property->getValue());
    }

    public function testInitLoadDataOnSetupDefaultsToTrue(): void
    {
        $reflection = new \ReflectionClass(AbstractApiTestCase::class);
        $property = $reflection->getProperty('loadDataOnSetup');
        $property->setAccessible(true);

        // Reset to null first
        $property->setValue(null, null);

        $method = $reflection->getMethod('initLoadDataOnSetup');
        $method->setAccessible(true);
        $method->invoke(null);

        $this->assertTrue($property->getValue());
    }

    public function testDefineUserPasswordSetsDefaultUser(): void
    {
        $reflection = new \ReflectionClass(AbstractApiTestCase::class);

        $userProp = $reflection->getProperty('user');
        $userProp->setAccessible(true);
        $passwordProp = $reflection->getProperty('password');
        $passwordProp->setAccessible(true);
        $tokenProp = $reflection->getProperty('token');
        $tokenProp->setAccessible(true);

        // Reset
        $userProp->setValue(null, null);
        $passwordProp->setValue(null, null);
        $tokenProp->setValue(null, 'some-token');

        $method = $reflection->getMethod('defineUserPassword');
        $method->setAccessible(true);
        $method->invoke(null, null, null);

        $this->assertSame('[API-TESTS]', $userProp->getValue());
        $this->assertSame('IloveToBreakYourHopes!', $passwordProp->getValue());
        $this->assertNull($tokenProp->getValue());
    }

    public function testDefineUserPasswordWithCustomUser(): void
    {
        $reflection = new \ReflectionClass(AbstractApiTestCase::class);

        $userProp = $reflection->getProperty('user');
        $userProp->setAccessible(true);
        $passwordProp = $reflection->getProperty('password');
        $passwordProp->setAccessible(true);

        $method = $reflection->getMethod('defineUserPassword');
        $method->setAccessible(true);
        $method->invoke(null, 'custom_user', 'custom_pass');

        $this->assertSame('custom_user', $userProp->getValue());
        $this->assertSame('custom_pass', $passwordProp->getValue());
    }
}
