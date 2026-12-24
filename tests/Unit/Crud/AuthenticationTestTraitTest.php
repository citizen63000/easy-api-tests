<?php

namespace EasyApiTests\Tests\Unit\Crud;

use EasyApiTests\Crud\AuthenticationTestTrait;
use PHPUnit\Framework\TestCase;

class AuthenticationTestTraitTest extends TestCase
{
    public function testTraitExists(): void
    {
        $this->assertTrue(trait_exists(AuthenticationTestTrait::class));
    }

    public function testTraitUsesAuthenticationTestFunctionsTrait(): void
    {
        $traits = class_uses(AuthenticationTestTrait::class);
        $this->assertContains('EasyApiTests\Crud\Functions\AuthenticationTestFunctionsTrait', $traits);
    }

    public function testTestMethodsExist(): void
    {
        $reflection = new \ReflectionClass(AuthenticationTestTrait::class);

        $methods = ['testAuthenticateWithGoodCredentials', 'testAuthenticateWithBadCredentials',
            'testRefreshToken', 'testRefreshTokenWithBadRefreshToken', 'testLogout'];

        foreach ($methods as $method) {
            $this->assertTrue($reflection->hasMethod($method), "Method {$method} should exist");
        }
    }

    public function testInitExecuteSetupOnAllTestExists(): void
    {
        $reflection = new \ReflectionClass(AuthenticationTestTrait::class);
        $this->assertTrue($reflection->hasMethod('initExecuteSetupOnAllTest'));
    }

    public function testRouteNamePropertiesExist(): void
    {
        $reflection = new \ReflectionClass(AuthenticationTestTrait::class);

        $this->assertTrue($reflection->hasProperty('authenticateRouteName'));
        $this->assertTrue($reflection->hasProperty('refreshTokenRouteName'));
        $this->assertTrue($reflection->hasProperty('logoutRouteName'));
    }

    public function testRouteNameDefaultValues(): void
    {
        $reflection = new \ReflectionClass(AuthenticationTestTrait::class);

        $prop = $reflection->getProperty('authenticateRouteName');
        $this->assertSame('fos_user_security_check', $prop->getDefaultValue());

        $prop = $reflection->getProperty('refreshTokenRouteName');
        $this->assertSame('gesdinet_jwt_refresh_token', $prop->getDefaultValue());

        $prop = $reflection->getProperty('logoutRouteName');
        $this->assertSame('api_logout', $prop->getDefaultValue());
    }
}
