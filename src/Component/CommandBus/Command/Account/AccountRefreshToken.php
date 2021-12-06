<?php

namespace Src\Component\CommandBus\Command\Account;

use DateTime;
use Src\Component\CommandBus as CommandBus;
use Src\Entity as Entity;
use Src\Exception\Http as Http;
use Src\Service\JWT;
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
     * @param \Src\Component\CommandBus\Input\InputInterface $input
     *
     * @return void
     * @throws \Src\Exception\Http\BadRequestException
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
     * @param \Src\Component\CommandBus\Input\InputInterface   $input
     * @param \Src\Component\CommandBus\Output\OutputInterface $output
     *
     * @return void
     * @throws \Src\Exception\Http\ConflictException
     * @throws \Src\Exception\Http\InternalServerError
     * @throws \Src\Exception\Http\UnauthorizedException
     */
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $userSession = $this->getEntityManager()->getRepository(Entity\UserSession::class)
            ->findOneBy(["refresh_token" => $input->getParameter("refresh_token")]);

        if (!$userSession instanceof Entity\UserSession) {
            throw new Http\UnauthorizedException("User is not found", "user_not_found");
        }

        $access_token = $this->JWT->makeAccessToken([
            "user_id" => $userSession->getId(),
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