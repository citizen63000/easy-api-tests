<?php

namespace EasyApiTests\Crud\Functions;

use Symfony\Component\HttpFoundation\Response;

trait CloneTestFunctionsTrait
{
    use CrudFunctionsTestTrait;

    /**
     * POST - Nominal case.
     */
    protected function doTestClone(?string $id = null, string $filename = 'clone.json', array $params = [], bool $testGetAfterClone = true, ?string $userLogin = null): void
    {
        // Request
        $params += [static::identifier => $id ?? static::defaultEntityId];
        $apiOutput = self::httpPostWithLogin(['name' => static::getCloneRouteName(), 'params' => $params], $userLogin);

        // Assert result
        static::assertEquals(Response::HTTP_CREATED, $apiOutput->getStatusCode());
        $result = $apiOutput->getData();
        $expectedResult = $this->getExpectedResponse($filename, static::$cloneActionType, $result, true);
        $clonedId = $result['id'] ?? null;
        static::assertAssessableContent($expectedResult, $result);
        static::assertEquals($expectedResult, $result, "Assert failed for file {$filename}");

        // Get after create
        if ($testGetAfterClone) {
            $this->doTestGetAfterSave($clonedId ?? ($expectedResult['id'] ?? null), $filename, $userLogin);
        }
    }

    /**
     * POST - Error case - 401 - Without authentication.
     */
    protected function doTestCloneWithoutAuthentication(?string $id = null, array $params = []): void
    {
        $params += [static::identifier => $id ?? static::defaultEntityId];
        $apiOutput = self::httpPost(['name' => static::getCloneRouteName(), 'params' => $params], [], false);
        static::assertApiProblemError($apiOutput, Response::HTTP_UNAUTHORIZED, [static::getErrorMessageJwtNotFound()]);
    }

    /**
     * POST - Error case - 403 - Missing right.
     */
    protected function doTestCloneWithoutRight(?string $id = null, array $params = [], ?string $userLogin = null): void
    {
        $params += [static::identifier => $id ?? static::defaultEntityId];

        if (null === $userLogin) {
            $userLogin = static::USER_NORULES_TEST_USERNAME;
        }

        $apiOutput = self::httpPostWithLogin(['name' => static::getCloneRouteName(), 'params' => $params], $userLogin);

        static::assertApiProblemError($apiOutput, Response::HTTP_FORBIDDEN, [static::getErrorMessageRestrictedAccess()]);
    }

    /**
     * POST - Error case - 403 - Forbidden action.
     *
     * @throws \Exception
     */
    protected function doTestCloneForbiddenAction(?string $id = null, array $params = [], ?string $userLogin = null, ?array $messages = null, $errorCode = Response::HTTP_UNPROCESSABLE_ENTITY): void
    {
        $params += [static::identifier => $id ?? static::defaultEntityId];
        $messages = $messages ?? [static::getErrorMessageRestrictedAccess()];

        $apiOutput = self::httpPostWithLogin(['name' => static::getCloneRouteName(), 'params' => $params], $userLogin);

        static::assertApiProblemError($apiOutput, $errorCode, $messages);
    }
}
