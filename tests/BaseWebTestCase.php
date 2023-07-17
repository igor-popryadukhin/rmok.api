<?php

namespace App\Tests;

use App\Repository;
use App\Service;
use Exception;
use Helmich\JsonAssert\JsonAssertions;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class BaseWebTestCase extends WebTestCase
{
    use JsonAssertions;

    private static string $jwt_token = '';
    private static array $jwt_tokens = [];

    protected function authorize(string $login): string
    {
        if (in_array($login, self::$jwt_tokens)) {
            return self::$jwt_tokens[$login];
        }

        /** @var Repository\UserRepository $userRepository */
        $userRepository = self::getContainer()->get(Repository\UserRepository::class);

        $user = $userRepository->findOneBy([
            'login' => $login,
        ]);

        if (is_null($user)) {
            throw new Exception('Тестовый пользователь не найден');
        }

        /** @var Service\JWT\JWTService $jwtService */
        $jwtService = self::getContainer()->get(Service\JWT\JWTService::class);

        self::$jwt_tokens[$login] = $jwtService
            ->encode(new Service\JWT\JWTPublicClaims(
                user_uuid: $user->getUuid()->toString(),
                organization_uuid: $user->getOrganization()->getUuid()->toString()
            ));

        return self::$jwt_tokens[$login];
    }

    public function assertArrayKeysDiff(array $expect, array $array)
    {
        $diff = CommonArray::arrayRecursiveDiffKeys(
            a: $expect,
            b: $array
        );

        $this->assertTrue(!count($diff), print_r($diff, true));
    }

    public function assertArrayKeysDiff2(array $expected, $actual)
    {
        CommonArray::arrayRecursiveCallFunction($actual, function ($key) use ($expected) {
            $this->assertTrue(CommonArray::arrayRecursiveKeyExists($expected, $key), sprintf('Key %s not found!', $key));
        });
    }
}
