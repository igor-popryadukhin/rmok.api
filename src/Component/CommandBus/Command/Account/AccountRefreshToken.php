<?php

namespace App\Component\CommandBus\Command\Account;

use App\Component\CommandBus as CommandBus;
use App\Entity as Entity;
use App\Exception\Http as Http;
use App\Service\JWT;
use DateTime;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Обновляет пару access token и refresh token.
 *
 * Ротация токенов обновления - это метод получения новых токенов доступа с использованием токенов обновления,
 * выходящий за рамки тихой аутентификации. Refresh token обновления, как правило, долговечны и могут
 * использоваться для запроса новых токенов доступа после истечения срока действия более короткоживущих токенов
 * доступа.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AccountRefreshToken extends CommandBus\AbstractCommand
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
                        "refresh_token" => [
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
        $userSession = $this->getEntityManager()->getRepository(Entity\UserSession::class)
            ->findOneBy(["refresh_token" => $input->getParameter("refresh_token")]);

        if (!$userSession instanceof Entity\UserSession) {
            throw new Http\UnauthorizedException("User is not found", "user_not_found");
        }

        $access_token = $this->JWT->makeAccessToken([
            "user_id" => $userSession->getUser()->getId(),
            "user_uuid" => $userSession->getUser()->getUuid(),
            "organization_id" => $userSession->getUser()->getOrganization()->getId(),
            "login" => $userSession->getUser()->getLogin(),
            "mercure" => [
                "subscribe" => [
                    "*"
                ]
            ]
        ]);

        // make refresh token
        $refresh_token = sha1(uniqid(sprintf("%d_", $userSession->getId()), true));
        $userSession->setRefreshToken($refresh_token);

        // Дата и время последнего обновления.
        $userSession->setRefreshTokenAt(new DateTime());

        // Если всего один проект, устанавливаем его по умолчанию.
        if ($userSession->getUser()->getProjects()->count() === 1) {
            $userSession->getUser()->setProject($userSession->getUser()->getProjects()->first());
        }

        $this->getEntityManager()->flush();

        $output->write([
            "access_token" => $access_token,
            "expires_in" => $this->JWT->getJwtExp(),
            "token_type" => "Bearer",
            "refresh_token" => $refresh_token
        ]);
    }
}