<?php


namespace Src\Controller\App;


use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Src\Classes\AbstractController;
use Src\Component\{CommandBus\CommandBus, CommandBus\Input\Input};
use Src\DBAL\{LogActionType, UserModeType};
use Src\Entity as Entity;
use Src\Exception\Http as Http;
use Src\Repository\{StatsActivityRepository, UserRepository};
use Src\Security\Open\JWTTokenStorage;
use Src\Service\JWT;
use Src\Service\SSENotification;
use Symfony\Component\{HttpFoundation\JsonResponse,
    HttpFoundation\Request,
    HttpFoundation\Response,
    Messenger\MessageBusInterface,
    Routing\Annotation\Route,
    Serializer\Exception\ExceptionInterface,
    Serializer\Normalizer\NormalizerInterface};

/**
 * Class AccountController
 *
 * @package Src\Controller\App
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
     * @Route(
     *     path="/authorization",
     *     methods={"POST"}
     * )
     * @param Request        $request
     * @param JWT            $JWT
     * @param UserRepository $userRepository
     *
     * @return JsonResponse
     * @throws \Src\Exception\Http\UnauthorizedException
     */
    public function authorization(Request $request, JWT $JWT, UserRepository $userRepository): JsonResponse
    {
        $user = $userRepository->findOneBy(["login" => $request->get("login")]);

        if (!$user instanceof Entity\User) {
            throw new Http\UnauthorizedException("User is not found", "user_not_found");
        }

        $password_hash = $user->getPassword();
        $password = $request->get("password");

        if (password_verify($password, $password_hash)) {

            $access_token = $JWT->makeAccessToken([
                "user_id" => $user->getId(),
                "organization_id" => $user->getOrganization()->getId(),
                "login" => $user->getLogin(),
                "mercure" => [
                    "subscribe" => [
                        "*"
                    ]
                ]
            ]);

            // make refresh token
            $refresh_token = $this->makeRefreshToken($access_token);
            $user->setRefreshToken($refresh_token);

            // Пишем дату входа
            $user->setLastLogin(new DateTime());

            // Если всего один проект, устанавливаем его по умолчанию.
            if ($user->getProjects()->count() === 1) {
                $user->setProject($user->getProjects()->first());
            }

            $this->em->flush();

            $this->logInfo(LogActionType::ACCOUNT_AUTHORIZATION);

            return $this->json([
                "access_token" => $access_token,
                "expires_in" => $JWT->getJwtExp(),
                "token_type" => "Bearer",
                "refresh_token" => $refresh_token
            ]);
        } else {
            throw new Http\UnauthorizedException("Incorrect login or password", "invalid_client");
        }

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
     * @param $token
     *
     * @return string
     */
    private function makeRefreshToken(string $token)
    {
        return sha1(uniqid("", true) . $token);
    }

    /**
     * @Route(
     *     path="/authorization/refresh-token",
     *     methods={"POST"}
     * )
     * @param Request        $request
     * @param JWT            $JWT
     * @param UserRepository $userRepository
     *
     * @return JsonResponse
     * @throws Http\UnauthorizedException
     */
    public function refreshToken(Request $request, JWT $JWT, UserRepository $userRepository): JsonResponse
    {
        $user = $userRepository->findOneBy(["refresh_token" => $request->get("refresh_token")]);

        if (!$user instanceof Entity\User) {
            throw new Http\UnauthorizedException("User is not found", "user_not_found");
        }

        $access_token = $JWT->makeAccessToken([
            "user_id" => $user->getId(),
            "organization_id" => $user->getOrganization()->getId(),
            "login" => $user->getLogin()
        ]);

        // make refresh token
        $refresh_token = $this->makeRefreshToken($access_token);
        $user->setRefreshToken($refresh_token);

        $this->em->flush();

        $this->logInfo(LogActionType::ACCOUNT_REFRESHTOKEN);

        return $this->json([
            "access_token" => $access_token,
            "expires_in" => $JWT->getJwtExp(),
            "token_type" => "Bearer",
            "refresh_token" => $refresh_token
        ]);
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
     * @param string                                  $status
     * @param EntityManagerInterface                  $entityManager
     * @param \Symfony\Component\Messenger\MessageBus $messageBus
     *
     * @return Response
     */
    public function setStatus(
        string                 $status,
        EntityManagerInterface $entityManager,
        MessageBusInterface    $messageBus
    ): Response
    {
        $currentUser = $this->getUser();
        $currentUser->setStatus($status);

        $entityManager->flush();

        $messageBus->dispatch(new SSENotification("profile-changed", [], $currentUser->getId()));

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
     * @param string                 $mode
     * @param EntityManagerInterface $entityManager
     *
     * @return Response
     * @throws \Src\Exception\Http\NotFoundException
     */
    public function mode(
        string                 $mode,
        EntityManagerInterface $entityManager,
        SSENotification        $SSENotification
    ): Response
    {
        $currentUser = $this->getUser();
        $currentUser->setMode($mode);

        if (!$currentUser->getProject() instanceof Entity\Project) {
            throw new Http\NotFoundException("Error");
        }

        $autoDialerParams = $entityManager
            ->getRepository(Entity\AutodialerParams::class)
            ->findOneBy([
                "project" => $currentUser->getProject()->getId()
            ]);

        if (!$autoDialerParams instanceof Entity\AutodialerParams) {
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

        $SSENotification->emitAdministration("account-mode-change", []);
        $SSENotification->emitAdministration("autodialer-journal-change", []);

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
     * @param \Src\Repository\StatsActivityRepository $statsActivityRepository
     * @param EntityManagerInterface                  $entityManager
     *
     * @return Response
     * @throws \Src\Exception\Http\NotFoundException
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
}
