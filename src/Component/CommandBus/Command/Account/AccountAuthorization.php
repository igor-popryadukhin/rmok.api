<?php

namespace App\Component\CommandBus\Command\Account;

use App\Component\CommandBus as CommandBus;
use App\Entity as Entity;
use App\Exception\Http as Http;
use App\Service\JWT;
use DateTime;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Для работы со всеми методами API Вам необходимо передавать в
 * запросе access_token — специальный ключ доступа. Он представляет собой строку
 * из латинских букв и цифр и может соответствовать отдельному пользователю,
 * сообществу или самому Вашему приложению.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AccountAuthorization extends CommandBus\AbstractCommand
    implements
    CommandBus\CommandBusHandleInterface,
    CommandBus\CommandBusValidator
{
    public function __construct(private JWT $JWT)
    {}

    /**
     * @param \App\Component\CommandBus\Input\InputInterface $input
     *
     * @return void
     * @throws \App\Exception\Http\BadRequestException
     */
    public function validate(CommandBus\Input\InputInterface $input)
    {
        $violations = $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "fields" => [
                        "login" => [
                            new Assert\Required()
                        ],
                        "password" => [
                            new Assert\Required()
                        ],
                        "meta" => [
                            new Assert\Optional()
                        ],
                    ]
                ])
            );


        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }

    /**
     * @param \App\Component\CommandBus\Input\InputInterface   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     *
     * @return void
     * @throws \App\Exception\Http\ConflictException
     * @throws \App\Exception\Http\InternalServerError
     * @throws \App\Exception\Http\UnauthorizedException
     */
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $user = $this->getEntityManager()->getRepository(Entity\User::class)
            ->findOneBy(["login" => $input->getParameter("login")]);

        if (!$user instanceof Entity\User) {
            throw new Http\UnauthorizedException("User is not found", "user_not_found");
        }

        $password_hash = $user->getPassword();
        $password = $input->getParameter("password");

        if (password_verify($password, $password_hash)) {

            $access_token = $this->JWT->makeAccessToken([
                "user_id" => $user->getId(),
                "user_uuid" => $user->getUuid(),
                "organization_id" => $user->getOrganization()->getId(),
                "login" => $user->getLogin(),
                "mercure" => [
                    "subscribe" => [
                        "*"
                    ]
                ]
            ]);

            // make refresh token
            $refresh_token = sha1(uniqid(sprintf("%d_", $user->getId()), true));
            $user->setRefreshToken($refresh_token);

            // Пишем дату входа
            $user->setLastLogin(new DateTime());

            // Если всего один проект, устанавливаем его по умолчанию.
            if ($user->getProjects()->count() === 1) {
                $user->setProject($user->getProjects()->first());
            }

            $rqs = Request::createFromGlobals();
            $userSession = new Entity\UserSession(
                $user,
                $refresh_token,
                $rqs->getClientIp(),
                $rqs->headers->get("User-Agent")
            );

            $browser = $input->getParameter("meta", []);

            if (key_exists("browser", $browser)) {
                if ( key_exists("name", $browser["browser"])) {
                    $userSession->setBrowserName($browser["browser"]["name"] ?? null);
                }
                if ( key_exists("version", $browser["browser"])) {
                    $userSession->setBrowserVersion($browser["browser"]["version"] ?? null);
                }
            }

            if (key_exists("os", $browser)) {
                if ( key_exists("name", $browser["os"])) {
                    $userSession->setOsName($browser["os"]["name"] ?? null);
                }
                if ( key_exists("version", $browser["os"])) {
                    $userSession->setOsVersion($browser["os"]["version"] ?? null);
                }
            }

            $user->getSessions()->add($userSession);

            $this->getEntityManager()->flush();

            $output->write([
                "access_token" => $access_token,
                "expires_in" => $this->JWT->getJwtExp(),
                "token_type" => "Bearer",
                "refresh_token" => $refresh_token
            ]);
        } else {
            throw new Http\UnauthorizedException("Incorrect login or password", "invalid_client");
        }
    }
}