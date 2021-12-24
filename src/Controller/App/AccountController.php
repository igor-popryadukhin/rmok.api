<?php


namespace App\Controller\App;


use App\Classes\AbstractController;
use App\Component\{CommandBus\CommandBus, CommandBus\Input\Input};
use App\DBAL\{LogActionType, UserModeType};
use App\Entity as Entity;
use App\Exception\Http as Http;
use App\Repository\{StatsActivityRepository};
use App\Security\Open\JWTTokenStorage;
use App\Service\SSEPublisherService;
use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\{HttpFoundation\JsonResponse,
    HttpFoundation\Request,
    HttpFoundation\Response,
    Routing\Annotation\Route,
    Serializer\Exception\ExceptionInterface,
    Serializer\Normalizer\NormalizerInterface};

/**
 * Class AccountController
 *
 * @package App\Controller\App
 * @Route("/account")
 */
class AccountController extends AbstractController
{
    private EntityManagerInterface $em;

    /**
     * AuthorizationController constructor.
     *
     * @param EntityManagerInterface $em
     * @param JWTTokenStorage        $JWTTokenStorage
     */
    public function __construct(EntityManagerInterface $em, JWTTokenStorage $JWTTokenStorage)
    {
        parent::__construct($JWTTokenStorage);

        $this->em = $em;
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
     * @param NormalizerInterface $normalizer
     *
     * @return JsonResponse
     * @throws ExceptionInterface
     */
    public function getProfile(NormalizerInterface $normalizer): JsonResponse
    {
        /** @var Entity\User $user */
        $user = $this->getUser();

        $userNormalized = $normalizer->normalize($user, "json", [
            "project",
            "organization",
            "role",
            "role.permissions",
            "country",
            "pbx_configuration.credentials",
            "pbx_configuration.rtc_configuration"
        ]);
        return $this->json($userNormalized);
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
     *     requirements={"status": "^\w+"},
     *     methods={"GET"}
     * )
     * @param string                           $status
     * @param EntityManagerInterface           $entityManager
     * @param \App\Service\SSEPublisherService $SSEPublisher
     *
     * @return Response
     */
    public function setStatus(
        string                 $status,
        EntityManagerInterface $entityManager,
        SSEPublisherService $SSEPublisher
    ): Response
    {
        $currentUser = $this->getUser();
        $currentUser->setStatus($status);

        $entityManager->flush();

        $SSEPublisher->emit("profile-changed", [], $currentUser->getId(), true);

        return new Response("", Response::HTTP_NO_CONTENT);
    }

    /**
     * Устанавливает режим работы аккаунта.
     *
     * @Route(
     *     path="/mode/{mode}",
     *     requirements={"mode": "incoming_autodialer|normal"},
     *     methods={"GET"}
     * )
     * @param string                           $mode
     * @param EntityManagerInterface           $entityManager
     * @param \App\Service\SSEPublisherService $SSEPublisher
     *
     * @return Response
     * @throws \App\Exception\Http\NotFoundException
     */
    public function mode(
        string                 $mode,
        EntityManagerInterface $entityManager,
        SSEPublisherService $SSEPublisher
    ): Response
    {
        $currentUser = $this->getUser();
        $currentUser->setMode($mode);

        if (!$currentUser->getProject() instanceof Entity\Project) {
            throw new Http\NotFoundException("Error");
        }

        $autoDialerParams = $entityManager
            ->getRepository(Entity\Autodialer::class)
            ->findOneBy([
                "project" => $currentUser->getProject()->getId()
            ]);

        if (!$autoDialerParams instanceof Entity\Autodialer) {
            throw new Http\NotFoundException("Error");
        }

        switch ($mode) {
            case UserModeType::NORMAL:
            {
                $journal = new Entity\AutodialerJournal($autoDialerParams, $currentUser, "Покидает линию");
                break;
            }
            case UserModeType::INCOMING_AUTODIALER:
            {
                $journal = new Entity\AutodialerJournal($autoDialerParams, $currentUser, "Выходит на линию");
                break;
            }
        }

        if ($journal instanceof Entity\AutodialerJournal) {
            $entityManager->persist($journal);
        }


        $entityManager->flush();

        $SSEPublisher->emitAdministration("account-mode-change", [], true);
        $SSEPublisher->emitAdministration("autodialer-journal-change", [], true);

        return new Response("", Response::HTTP_NO_CONTENT);
    }

    /**
     * Записывает в базу данных информацию о начале выполнения некоторого действия и возвращает идентификатор.
     *
     * @Route(
     *     path="/monitoring",
     *     methods={"POST"}
     * )
     * @param Request                $request
     * @param EntityManagerInterface $entityManager
     *
     * @return Response
     */
    public function monitoringStart(
        Request                  $request,
        EntityManagerInterface   $entityManager
    ): Response
    {
        $stateActivity = new Entity\StatsActivity();
        $stateActivity->setUser($this->getUser());
        $stateActivity->setOrganization($this->getUser()->getOrganization());

        if ($this->getUser()->getProject() instanceof Entity\Project) {
            $stateActivity->setProject($this->getUser()->getProject());
        }

        if ($this->getUser()->getGroup() instanceof Entity\UserGroup) {
            $stateActivity->setGroup($this->getUser()->getGroup());
        }

        $stateActivity->setName($request->get("name"));
        $stateActivity->setStartActionAt(new DateTime());

        $entityManager->persist($stateActivity);
        $entityManager->flush();


        return $this->json([
            "id" => $stateActivity->getId()
        ], Response::HTTP_CREATED);
    }

    /**
     * Записывает в базу данных информацию о завершении выполнения некоторого действия используя идентификатор.
     *
     * @Route(
     *     path="/monitoring/{id}",
     *     methods={"PATCH"}
     * )
     * @param int                                     $id
     * @param \App\Repository\StatsActivityRepository $statsActivityRepository
     * @param EntityManagerInterface                  $entityManager
     *
     * @return Response
     * @throws \App\Exception\Http\NotFoundException
     */
    public function monitoringEnd(
        int $id,
        StatsActivityRepository $statsActivityRepository,
        EntityManagerInterface $entityManager
    ): Response
    {
        $stateActivity = $statsActivityRepository->find($id);

        if (!$stateActivity instanceof Entity\StatsActivity) {
            throw new Http\NotFoundException("Action not found");
        }

        $stateActivity->setEndActionAt(new DateTime());
        $entityManager->flush();

        return new Response("", Response::HTTP_NO_CONTENT);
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

    /**
     * Устанавливает состояние занятости
     *
     * @Route(
     *     path="/online/{value}",
     *     requirements={"state": "true|false"},
     *     methods={"GET"}
     * )
     * @param string                 $value
     * @param EntityManagerInterface $entityManager
     *
     * @return Response
     */
    public function onlineStatus(
        string                 $value,
        EntityManagerInterface $entityManager
    ): Response
    {
        $currentUser = $this->getUser();
        $currentUser->setOnline(filter_var($value, FILTER_VALIDATE_BOOLEAN));
        $entityManager->flush();
        return new Response("", Response::HTTP_NO_CONTENT);
    }
}
