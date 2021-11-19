<?php


namespace Src\Controller\App;


use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Jose\Component\Core\AlgorithmManager;
use Src\Classes\AbstractController;
use Src\Component\CommandBus\CommandBus;
use Src\Component\CommandBus\Input\Input;
use Src\DBAL\LogActionType;
use Src\DBAL\UserModeType;
use Src\Entity\AutodialerJournal;
use Src\Entity\AutodialerParams;
use Src\Entity\Project;
use Src\Entity\StatsActivity;
use Src\Entity\User;
use Src\Entity\UserGroup;
use Src\Exception\Http\NotFoundException;
use Src\Exception\Http\UnauthorizedException;
use Src\Message\SSENotification;
use Src\Repository\StatsActivityRepository;
use Src\Repository\UserRepository;
use Src\Security\Open\JWTTokenStorage;
use Src\Service\JWT;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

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
     * @var AlgorithmManager
     */
    private AlgorithmManager $algorithmManager;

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
     * @throws UnauthorizedException
     */
    public function authorization(Request $request, JWT $JWT, UserRepository $userRepository): JsonResponse
    {
        $user = $userRepository->findOneBy(["login" => $request->get("login")]);

        if (!$user instanceof User) {
            throw new UnauthorizedException("User is not found", "user_not_found");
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
            throw new UnauthorizedException("Incorrect login or password", "invalid_client");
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
     * @throws UnauthorizedException
     */
    public function refreshToken(Request $request, JWT $JWT, UserRepository $userRepository): JsonResponse
    {
        $user = $userRepository->findOneBy(["refresh_token" => $request->get("refresh_token")]);

        if (!$user instanceof User) {
            throw new UnauthorizedException("User is not found", "user_not_found");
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
        /** @var User $user */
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
     * @Route(
     *     path="/mode/{mode}",
     *     requirements={"mode": "incoming_autodialer|normal"},
     *     methods={"GET"}
     * )
     * @param string                 $mode
     * @param EntityManagerInterface $entityManager
     *
     * @return Response
     */
    public function mode(
        string                 $mode,
        EntityManagerInterface $entityManager
    ): Response
    {
        $currentUser = $this->getUser();
        $currentUser->setMode($mode);

        if (!$currentUser->getProject() instanceof Project) {
            throw new NotFoundException("Error");
        }

        $autoDialerParams =  $entityManager->getRepository(AutodialerParams::class)->find($currentUser->getProject()->getId());

        if (!$autoDialerParams instanceof AutodialerParams) {
            throw new NotFoundException("Error");
        }

        switch ($mode) {
            case UserModeType::NORMAL: {
                $journal = new AutodialerJournal($autoDialerParams, $currentUser, "Ушёл");
                break;
            }
            case UserModeType::INCOMING_AUTODIALER: {
                $journal = new AutodialerJournal($autoDialerParams, $currentUser, "На линии");
                break;
            }
        }

        if ($journal instanceof AutodialerJournal) {
            $entityManager->persist($journal);
        }


        $entityManager->flush();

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
        $stateActivity = new StatsActivity();
        $stateActivity->setUser($this->getUser());
        $stateActivity->setOrganization($this->getUser()->getOrganization());

        if ($this->getUser()->getProject() instanceof Project) {
            $stateActivity->setProject($this->getUser()->getProject());
        }

        if ($this->getUser()->getGroup() instanceof UserGroup) {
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

        if (!$stateActivity instanceof StatsActivity) {
            throw new NotFoundException("Action not found");
        }

        $stateActivity->setEndActionAt(new DateTime());
        $entityManager->flush();

        return new Response("", Response::HTTP_NO_CONTENT);
    }
}
