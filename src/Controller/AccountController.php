<?php

namespace App\Controller;

use App\Classes\AbstractController;
use App\Component\CommandBus\CommandBus;
use App\Component\CommandBus\Input\Input;
use App\Entity;
use App\Exception\Http\BadRequestException;
use App\Repository\UserSessionRepository;
use App\Service\PHPAMIClientService;
use App\Service\SSEPublisherService;
use Doctrine\ORM\EntityManagerInterface;
use PHPAMI\Action\QueuePauseAction;
use PHPAMI\Client\PHPAMIClientException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Class AccountController.
 */
#[Route(path: '/account')]
class AccountController extends AbstractController
{
    /**
     * Создаёт новый токен доступа.
     *
     * @throws BadRequestException
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    #[Route(
        path: '/authorization',
        methods: ['POST']
    )]
    public function authorization(
        Request $request,
        CommandBus $commandBus
    ): JsonResponse {
        return $this->json(
            $commandBus->get('AccountAuthorization')
            ->setup(new Input($request->request->all()))
            ->validate()
            ->handle()
            ->getData()
        );
    }

    #[Route(
        path: '/logout',
        methods: ['GET']
    )]
    public function logout(
        EntityManagerInterface $entityManager,
        UserSessionRepository $userSessionRepository
    ): Response {
        $currentSession = $userSessionRepository->findOneBy([
            'refresh_token' => $this->getUser()->getRefreshToken(),
        ]);

        if ($currentSession instanceof Entity\UserSession) {
            $currentSession->setActual(false);
            $entityManager->flush();
        }

        return new Response('', Response::HTTP_NO_CONTENT);
    }

    /**
     * Обновляет пару access token и refresh token.
     */
    #[Route(
        path: '/authorization/refresh-token',
        methods: ['POST']
    )]
    public function refreshToken(
        Request $request,
        CommandBus $commandBus
    ): JsonResponse {
        return $this->json(
            $commandBus->get('AccountRefreshToken')
            ->setup(new Input($request->request->all()))
            ->validate()
            ->handle()
            ->getData()
        );
    }

    #[Route(
        path: '/profile',
        methods: ['GET']
    )]
    public function getProfile(CommandBus $commandBus): JsonResponse
    {
        if (1 === $this->getUser()->getProjects()->count() && $this->getUser()->getProject() instanceof Entity\Project) {
            $this->getUser()
                ->setProject(
                    $this->getUser()
                    ->getProjects()
                    ->first()
                );
        }

        return $this->json(
            $commandBus
            ->get('AccountProfile')
            ->handle()
            ->getData()
        );
    }

    /**
     * Редактирует информацию текущего профиля.
     */
    #[Route(path: '/profile', methods: ['PATCH'])]
    public function updateProfile(
        Request $request,
        CommandBus $commandBus
    ): Response {
        $input = new Input($request->request->all());
        $input->setParameter('user_id', $this->getUser()->getId());

        $commandBus
            ->get('UserEdit')
            ->setup($input)
            ->validate()
            ->handle();

        return new Response();
    }

    /**
     * @throws PHPAMIClientException
     */
    #[Route(path: '/status/{status}', requirements: ['status' => 'normal|dnd|away'], methods: ['PUT'])]
    public function setStatus(
        string $status,
        EntityManagerInterface $entityManager,
        SSEPublisherService $SSEPublisher,
        PHPAMIClientService $PHPAMIClientService
    ): Response {
        $currentUser = $this->getUser();
        $currentUser->setStatus($status);

        if (is_null($currentUser->getPbxConfig())) {
            return $this->json([
                'message' => 'success',
            ], Response::HTTP_OK);
        }

        $interface = sprintf('PJSIP/%s', $currentUser->getPbxConfig()->getLogin());
        $PHPAMIClientService->open();
        if ('dnd' === $status) {
            $PHPAMIClientService->send(new QueuePauseAction(
                interface: $interface,
                paused: true,
                reason: 'dnd'
            ));
        } else {
            $PHPAMIClientService->send(new QueuePauseAction(
                interface: $interface,
                paused: false
            ));
        }
        $PHPAMIClientService->close();

        $entityManager->flush();

        $SSEPublisher->emit(
            name: 'profile:changed',
            uuid: $currentUser->getUuid()->toString(),
            async: true
        );

        return new Response('', Response::HTTP_NO_CONTENT);
    }

    /**
     * @throws PHPAMIClientException
     */
    #[Route(path: '/dnd/{status}', requirements: ['status' => 'true|false'], methods: ['PUT'])]
    public function setDNDStatus(
        string $status,
        Request $request,
        PHPAMIClientService $PHPAMIClientService
    ): Response {
        $currentUser = $this->getUser();

        if ($currentUser->getPbxConfig() instanceof Entity\UserPBXConfig) {
            $interface = sprintf('PJSIP/%s', $currentUser->getPbxConfig()->getLogin());

            $PHPAMIClientService->open();
            $PHPAMIClientService->send(new QueuePauseAction(
                interface: $interface,
                paused: filter_var($status, FILTER_VALIDATE_BOOLEAN),
                reason: $request->get('reason')
            ));
            $PHPAMIClientService->close();
        }

        return $this->json([
            'message' => 'success',
        ], Response::HTTP_OK);
    }

    /**
     * Устанавливает состояние занятости.
     */
    #[Route(path: '/busy/{value}', requirements: ['state' => 'true|false'], methods: ['GET'])]
    public function busyState(
        string $value,
        EntityManagerInterface $entityManager
    ): Response {
        $currentUser = $this->getUser();
        $currentUser->setBusy(filter_var($value, FILTER_VALIDATE_BOOLEAN));
        $entityManager->flush();

        return new Response('', Response::HTTP_NO_CONTENT);
    }
}
