<?php

namespace App\Component\CommandBus\Command\Account;

use App\Component\CommandBus;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\Entity;
use App\Exception\Http\UnauthorizedException;
use App\Service\JWT;
use DateTime;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Для работы со всеми методами API Вам необходимо передавать в
 * запросе access_token — специальный ключ доступа. Он представляет собой строку
 * из латинских букв и цифр и может соответствовать отдельному пользователю,
 * сообществу или самому Вашему приложению.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AccountAuthorization extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    public function __construct(private JWT\JWTService $JWTService)
    {
    }

    /**
     * @param InputInterface $input
     */
    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    'fields' => [
                        'login' => [
                            new Assert\Required(),
                        ],
                        'password' => [
                            new Assert\Required(),
                        ],
                        'meta' => [
                            new Assert\Optional(),
                        ],
                    ],
                ])
            );
    }

    /**
     * @param InputInterface  $input
     * @param OutputInterface $output
     *
     * @return void
     *
     * @throws UnauthorizedException
     */
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $user = $this->getEntityManager()->getRepository(Entity\User::class)
            ->findOneBy(['login' => $input->getParameter('login')]);

        if (!$user instanceof Entity\User) {
            throw new UnauthorizedException('User is not found', 'user_not_found');
        }

        $password = $input->getParameter('password');

        if (password_verify($password, $user->getPassword())) {
            $access_token = $this->JWTService
                ->encode(new JWT\JWTPublicClaims(
                    user_uuid: $user->getUuid()->toString(),
                    organization_uuid: $user->getOrganization()->getUuid()->toString()
                ));

            // make refresh token
            $refresh_token = sha1(uniqid(sprintf('%d_', $user->getUuid()->toString()), true));
            $user->setRefreshToken($refresh_token);

            // Пишем дату входа
            $user->setLastLogin(new DateTime());

            // Если всего один проект, устанавливаем его по умолчанию.
            if (1 === $user->getProjects()->count()) {
                $user->setProject($user->getProjects()->first());
            }

            $rqs = Request::createFromGlobals();
            $userSession = new Entity\UserSession(
                $user,
                $refresh_token,
                $rqs->getClientIp(),
                $rqs->headers->get('User-Agent')
            );

            $browser = $input->getParameter('meta', []);

            if (key_exists('browser', $browser)) {
                if (key_exists('name', $browser['browser'])) {
                    $userSession->setBrowserName($browser['browser']['name'] ?? null);
                }
                if (key_exists('version', $browser['browser'])) {
                    $userSession->setBrowserVersion($browser['browser']['version'] ?? null);
                }
            }

            if (key_exists('os', $browser)) {
                if (key_exists('name', $browser['os'])) {
                    $userSession->setOsName($browser['os']['name'] ?? null);
                }
                if (key_exists('version', $browser['os'])) {
                    $userSession->setOsVersion($browser['os']['version'] ?? null);
                }
            }

            $user->getSessions()->add($userSession);
            $user->setCurrentSession($userSession);

            $this->getEntityManager()->flush();

            $output->write([
                'access_token' => $access_token,
                'expires_in' => $this->JWTService->decode($access_token)->getPrivateClaims()->getExp(),
                'token_type' => 'Bearer',
                'refresh_token' => $refresh_token,
            ]);
        } else {
            throw new UnauthorizedException('Incorrect login or password', 'invalid_client');
        }
    }
}
