<?php

namespace App\Security;

use App\Entity\User;
use App\Exception\Http;
use App\Exception\Http\UnauthorizedException;
use App\Service\JWT\JWTService;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;

/**
 * Class Authenticator.
 */
class Authenticator extends AbstractAuthenticator
{
    private string $code_error = 'user_unauthorized';
    private string $message_error = '';

    /**
     * Authenticator constructor.
     */
    public function __construct(
        private JWTService $JWTService,
        private EntityManagerInterface $entityManager
    ) {
    }

    public function supports(Request $request): bool
    {
        // Поддерживается всегда
        return true;
    }

    /**
     * @return JsonResponse
     */
    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        return new JsonResponse([
            'error_code' => $this->code_error,
            'error_message' => empty($this->message_error) ? 'User unauthorized' : $this->message_error,
        ], Response::HTTP_UNAUTHORIZED, [
            'Access-Control-Allow-Origin' => '*',
        ]);
    }

    /**
     * {@inheritDoc}
     */
    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $providerKey): ?Response
    {
        return null;
    }

    /**
     * @throws UnauthorizedException
     */
    public function authenticate(Request $request): Passport
    {
        if (preg_match('/Bearer\s+(.*?)$/m', $request->headers->get('authorization'), $match)) {
            $token = $match[1];
        } elseif ($request->get('token', false)) {
            $token = $request->get('token');
        } else {
            throw new Http\UnauthorizedException('Authentication error');
        }

        try {
            $payload = $this->JWTService->decode($token);
        } catch (Exception $exception) {
            throw new Http\UnauthorizedException('Authentication error');
        }

        return new SelfValidatingPassport(new UserBadge($payload->getPublicClaims()->getUserUuid(), function (string $userIdentifier) {
            return $this->entityManager->getRepository(User::class)->findOneBy([
                'uuid' => $userIdentifier,
            ]);
        }));
    }
}
