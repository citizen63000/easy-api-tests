<?php

namespace EasyApiTests\Crud;

use EasyApiTests\Crud\Functions\GetListTestFunctionsTrait;

trait GetListTestTrait
{
    use GetListTestFunctionsTrait;

    protected static $paginationPage = 2;
    protected static $paginationLimit = 3;

    protected static function initExecuteSetupOnAllTest(): void
    {
        static::$executeSetupOnAllTest = false;
    }

    /**
     * GET - Nominal case.
     */
    public function testGet(): void
    {
        $this->doTestGetListPaginate('nominalCase.json', 1, 10);
    }

    /**
     * GET - Nominal case.
     */
    public function testGetAll(): void
    {
        $this->doTestGetList('getAll.json');
    }

    /**
     * GET - Page Limit .
     */
    public function testGetPageLimit(): void
    {
        $this->doTestGetListPaginate('page'.static::$paginationPage.'Limit'.static::$paginationLimit.'.json', static::$paginationPage, static::$paginationLimit);
    }

    /**
     * GET - Error case - 401 - Without authentication.
     */
    public function testGetWithoutAuthentication(): void
    {
        $this->doTestGetWithoutAuthentication();
    }

    /**
     * GET - Error case - 403 - Missing ADMIN role.
     */
    public function testGetWithoutRight(): void
    {
        $this->doTestGetWithoutRight();
    }
}
