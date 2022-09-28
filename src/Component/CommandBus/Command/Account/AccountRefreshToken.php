<?php

namespace App\Component\CommandBus\Command\Account;

use App\Component\CommandBus;
use App\Entity;
use App\Exception\Http;
use App\Service\JWT;
use DateTime;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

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
class AccountRefreshToken extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    public function __construct(private readonly JWT\JWTService $JWTService)
    {
    }

    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    'fields' => [
                        'refresh_token' => [
                            new Assert\Required(),
                            new Assert\Type('string'),
                        ],
                    ],
                ])
            );
    }

    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output): void
    {
        $userSession = $this->getEntityManager()->getRepository(Entity\UserSession::class)
            ->findOneBy([
                'refresh_token' => $input->getParameter('refresh_token'),
                'actual' => true,
            ]);

        if (!$userSession instanceof Entity\UserSession) {
            throw new Http\UnauthorizedException('Session not valid, if you have valid login information, please log in again.');
        }

        $access_token = $this->JWTService
            ->encode(new JWT\JWTPublicClaims(
                user_uuid: $userSession->getUser()->getUuid()->toString(),
                organization_uuid: $userSession->getUser()->getOrganization()->getUuid()->toString()
            ));

        // make refresh token
        $refresh_token = sha1(uniqid(sprintf('%d_', $userSession->getUser()->getUuid()->toString()), true));
        $userSession->setRefreshToken($refresh_token);

        // Дата и время последнего обновления.
        $userSession->setRefreshTokenAt(new DateTime());

        $this->getEntityManager()->flush();

        $output->write([
            'access_token' => $access_token,
            'expires_in' => $this->JWTService->decode($access_token)->getPrivateClaims()->getExp(),
            'token_type' => 'Bearer',
            'refresh_token' => $refresh_token,
        ]);
    }
}
