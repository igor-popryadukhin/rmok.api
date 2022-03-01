<?php


namespace App\Controller\App;


use App\Classes\AbstractController;
use App\Component\{CommandBus\CommandBus, CommandBus\Input\Input};
use App\DBAL\{LogActionType};
use App\Entity as Entity;
use App\Exception\Http as Http;
use App\Repository\{StatisticManagerEmploymentRepository};
use App\Security\Open\JWTTokenStorage;
use App\Service\PHPAMIClientService;
use App\Service\SSEPublisherService;
use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use PHPAMI\Action\QueuePauseAction;
use Symfony\Component\{HttpFoundation\JsonResponse,
    HttpFoundation\Request,
    HttpFoundation\Response,
    Routing\Annotation\Route};

/**
 * Class AccountController
 *
 * @package App\Controller\App
 * @Route("/account")
 */
class AccountController extends AbstractController
{
    /**
     * AuthorizationController constructor.
     *
     * @param JWTTokenStorage        $JWTTokenStorage
     */
    public function __construct(JWTTokenStorage $JWTTokenStorage)
    {
        parent::__construct($JWTTokenStorage);
    }

    /**
     * Создаёт новый токен доступа.
     *
     * @Route(
     *     path="/authorization",
     *     methods={"POST"}
     * )
     * @param Request                              $request
     * @param \App\Component\CommandBus\CommandBus $commandBus
     *
     * @return JsonResponse
     */
    public function authorization(
        Request    $request,
        CommandBus $commandBus
    ): JsonResponse
    {
        return $this->json($commandBus->get("AccountAuthorization")
            ->setup(new Input($request->request->all()))
            ->validate()
            ->handle()
            ->getData()
        );
    }

    /**
     * @Route(
     *     path="/logout",
     *     methods={"GET"}
     * )
     * @param EntityManagerInterface $entityManager
     *
     * @return Response
     */
    public function logout(EntityManagerInterface $entityManager): Response
    {
        // Реализуй некоторый механизм
        $this->logInfo(LogActionType::ACCOUNT_LOGOUT);

        return new Response("");
    }

    /**
     * Обновляет пару access token и refresh token.
     *
     * @Route(
     *     path="/authorization/refresh-token",
     *     methods={"POST"}
     * )
     * @param Request                              $request
     * @param \App\Component\CommandBus\CommandBus $commandBus
     *
     * @return JsonResponse
     */
    public function refreshToken(
        Request    $request,
        CommandBus $commandBus
    ): JsonResponse
    {
        return $this->json($commandBus->get("AccountRefreshToken")
            ->setup(new Input($request->request->all()))
            ->validate()
            ->handle()
            ->getData()
        );
    }

    /**
     * @Route(
     *     path="/profile",
     *     methods={"GET"}
     * )
     * @param \App\Component\CommandBus\CommandBus $commandBus
     *
     * @return JsonResponse
     */
    public function getProfile(CommandBus $commandBus): JsonResponse
    {
        return $this->json($commandBus
            ->get("AccountProfile")
            ->handle()
            ->getData()
        );
    }

    /**
     * Редактирует информацию текущего профиля.
     *
     * @Route(
     *     path="/profile",
     *     methods={"PATCH"}
     * )
     * @param Request    $request
     * @param CommandBus $commandBus
     *
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function updateProfile(
        Request $request,
        CommandBus $commandBus
    ): Response
    {
        $input = new Input($request->request->all());
        $input->setParameter("user_id", $this->getUser()->getId());

        $commandBus
            ->get("UserEdit")
            ->setup($input)
            ->validate()
            ->handle();

        return new Response();
    }

    /**
     * @Route(
     *     path="/status/{status}",
     *     requirements={"status": "normal|dnd|away"},
     *     methods={"PUT"}
     * )
     * @param string                           $status
     * @param EntityManagerInterface           $entityManager
     * @param \App\Service\SSEPublisherService $SSEPublisher
     * @param \App\Service\PHPAMIClientService $PHPAMIClientService
     *
     * @return Response
     * @throws \PHPAMI\Client\PHPAMIClientException
     */
    public function setStatus(
        string                 $status,
        EntityManagerInterface $entityManager,
        SSEPublisherService    $SSEPublisher,
        PHPAMIClientService    $PHPAMIClientService
    ): Response
    {
        $currentUser = $this->getUser();
        $currentUser->setStatus($status);

        if (is_null($currentUser->getPbxConfig())) {
            return $this->json([
                "message" => "success"
            ], Response::HTTP_OK);
        }

        $interface = sprintf("PJSIP/%s", $currentUser->getPbxConfig()->getLogin());
        $PHPAMIClientService->open();
        if ($status === "dnd") {
            $PHPAMIClientService->send(new QueuePauseAction(
                interface: $interface,
                paused: true,
                reason: "dnd"
            ));
        } else {
            $PHPAMIClientService->send(new QueuePauseAction(
                interface: $interface,
                paused: false
            ));
        }
        $PHPAMIClientService->close();


        $entityManager->flush();
        $SSEPublisher->emit("profile-changed", [], $currentUser->getId(), true);

        return new Response("", Response::HTTP_NO_CONTENT);
    }

    /**
     * @Route(
     *     path="/dnd/{status}",
     *     requirements={"status": "true|false"},
     *     methods={"PUT"}
     * )
     * @param string                                    $status
     * @param \Symfony\Component\HttpFoundation\Request $request
     * @param \App\Service\PHPAMIClientService          $PHPAMIClientService
     *
     * @return Response
     * @throws \PHPAMI\Client\PHPAMIClientException
     */
    public function setDNDStatus(
        string              $status,
        Request             $request,
        PHPAMIClientService $PHPAMIClientService
    ): Response
    {
        $currentUser = $this->getUser();

        if ($currentUser->getPbxConfig() instanceof Entity\UserPBXConfig) {
            $interface = sprintf("PJSIP/%s", $currentUser->getPbxConfig()->getLogin());

            $PHPAMIClientService->open();
            $PHPAMIClientService->send(new QueuePauseAction(
                interface: $interface,
                paused: filter_var($status, FILTER_VALIDATE_BOOLEAN),
                reason: $request->get("reason")
            ));
            $PHPAMIClientService->close();
        }

        return $this->json([
            "message" => "success"
        ], Response::HTTP_OK);
    }

    /**
     * Устанавливает состояние занятости
     *
     * @Route(
     *     path="/busy/{value}",
     *     requirements={"state": "true|false"},
     *     methods={"GET"}
     * )
     * @param string                 $value
     * @param EntityManagerInterface $entityManager
     *
     * @return Response
     */
    public function busyState(
        string                 $value,
        EntityManagerInterface $entityManager
    ): Response
    {
        $currentUser = $this->getUser();
        $currentUser->setBusy(filter_var(    $value, FILTER_VALIDATE_BOOLEAN));
        $entityManager->flush();
        return new Response("", Response::HTTP_NO_CONTENT);
    }
}
