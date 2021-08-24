<?php

namespace Src\Controller\App;

use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Src\Classes\AbstractController;
use Src\Component\CommandBus\CommandBus;
use Src\Component\CommandBus\Input\Input;
use Src\DBAL\LogActionType;
use Src\Entity\Contact;
use Src\Entity\Project;
use Src\Entity\User;
use Src\Entity\UserGroup;
use Src\Exception\Http\AccessDeniedException;
use Src\Exception\Http\BadRequestException;
use Src\Exception\Http\NotFoundException;
use Src\Repository\ContactRepository;
use Src\Repository\ProjectRepository;
use Src\Repository\UserRepository;
use Src\Security\Voter\UserManagementVoter;
use Src\Validator\PropertyValidator\PropertyValidator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Class UserController
 *
 * @package Src\Controller\App
 * @Route("/users")
 */
class UserController extends AbstractController
{
    /**
     * @Route(methods={"GET"})
     * @param Request    $request
     * @param CommandBus $commandBus
     *
     * @return JsonResponse
     * @throws \Src\Exception\Http\AccessDeniedException
     * @throws \Src\Exception\Http\BadRequestException
     */
    public function getUsers(
        Request    $request,
        CommandBus $commandBus
    ): JsonResponse
    {

        $input = new Input($request->query->all());

        if (!$this->isGranted("ROLE_ADMIN") or !$this->isGranted("ROLE_RCC")) {
            $myGroup = $this->getUser()->getGroup();
            if (!$myGroup instanceof UserGroup) {
                throw new AccessDeniedException("Доступ запрещён!");
            }
            $input->setParameter("user_group_id", $myGroup->getId());
        }

        return $commandBus->get("UserGet")
            ->handle($input);
    }


    /**
     * Создать нового пользователя
     *
     * @Route(methods={"POST"})
     * @param Request    $request
     * @param CommandBus $commandBus
     *
     * @return Response
     * @throws BadRequestException
     */
    public function userCreate(
        Request    $request,
        CommandBus $commandBus
    ): Response
    {
        return $commandBus->get("UserCreate")->handle(new Input($request->request->all()));
    }


    /**
     * @Route(
     *     path="/{id}",
     *     requirements={"id": "\d+"},
     *     methods={"PATCH"}
     *     )
     * @param int        $id
     * @param Request    $request
     * @param CommandBus $commandBus
     *
     * @return Response
     * @throws BadRequestException
     */
    public function edit(
        int        $id,
        Request    $request,
        CommandBus $commandBus
    ): Response
    {
        $input = new Input($request->request->all());
        $input->setParameter("user_id", $id);

        return $commandBus->get("UserEdit")->handle($input);
    }


    /**
     * Удаление пользователя системы.
     *
     * @Route(
     *     path="/{user_id}",
     *     requirements={"user_id": "\d+"},
     *     methods={"DELETE"}
     *     )
     * @param int                    $user_id
     * @param Request                $request
     * @param UserRepository         $userRepository
     * @param ContactRepository      $contactRepository
     * @param EntityManagerInterface $entityManager
     * @param PropertyValidator      $validator
     *
     * @return Response
     * @throws BadRequestException
     * @throws NotFoundException
     * @throws Exception
     */
    public function delete(
        int $user_id,
        Request $request,
        UserRepository $userRepository,
        ContactRepository $contactRepository,
        EntityManagerInterface $entityManager,
        PropertyValidator $validator
    ): Response
    {
        $validator->validate($request->request->all(), [
            "receiver_user_id" => [
                new Assert\Optional([
                    "constraints" => [
                        new Assert\Positive()
                    ]
                ])
            ]
        ]);

        $targetUser = $userRepository->find($user_id);

        if (!$targetUser instanceof User) {
            throw new NotFoundException("User not found.", "user_not_found");
        }

        $this->denyAccessUnlessGranted(UserManagementVoter::DELETE, $targetUser);

        try {
            $entityManager->getConnection()->beginTransaction();

            // Если есть кому передать контакты, передаём
            if ($request->request->has("receiver_user_id")) {
                $contactRepository->moveContacts($user_id, $request->get("receiver_user_id"));
            } else {
                // Удаление контактов
                $targetUser->getContacts()
                    ->forAll(function (Contact $contact) {
                        $contact->delete();
                        return true;
                    });
            }

            // Устанавливаю дату удаления, она же будет означать, что пользователь удалён.
            $targetUser->setDeletedAt(new DateTime());

            $entityManager->flush();
            $entityManager->commit();
        } catch (Exception $exception) {
            $entityManager->rollback();
            throw $exception;
        }

        $this->logInfo(LogActionType::USER_DELETE, [
            "id" => $user_id
        ]);

        // Теперь это пользователь для Doctrine не существует!
        return new Response("", Response::HTTP_NO_CONTENT);
    }


    /**
     * @Route(
     *     path="/{id}",
     *     requirements={"id": "\d+"},
     *     methods={"GET"}
     *     )
     * @param int                 $id
     * @param Request             $request
     * @param UserRepository      $userRepository
     * @param NormalizerInterface $normalizer
     *
     * @return JsonResponse
     * @throws ExceptionInterface
     * @throws NotFoundException
     */
    public function getById(
        int $id,
        Request $request,
        UserRepository $userRepository,
        NormalizerInterface $normalizer
    ): JsonResponse
    {
        $user = $userRepository->find($id);

        if (!$user instanceof User) {
            throw new NotFoundException("User not found.", "user_not_found");
        }

        // $this->denyAccessUnlessGranted(UserVoter::VIEW, $user);

        $fields = array_map(function ($e) {
            return trim($e);
        }, explode(",", $request->get("fields", "role,project")));

        $userNormalized = $normalizer->normalize($user, "json", $fields);

        return $this->json($userNormalized);
    }


    /**
     * Установить проект пользователю
     *
     * @Route(
     *     path="/{user_id}/projects/{project_id}",
     *     requirements={"user_id": "\d+"},
     *     requirements={"project_id": "\d+"},
     *     methods={"GET", "PATCH"}
     * )
     * @param int                    $user_id
     * @param int                    $project_id
     * @param Request                $request
     * @param UserRepository         $userRepository
     * @param ProjectRepository      $projectRepository
     * @param EntityManagerInterface $manager
     * @param TranslatorInterface    $translator
     *
     * @return Response
     * @throws NotFoundException
     */
    public function setProject(
        int $user_id,
        int $project_id,
        Request $request,
        UserRepository $userRepository,
        ProjectRepository $projectRepository,
        EntityManagerInterface $manager,
        TranslatorInterface $translator
    ): Response
    {
        $project = $projectRepository->find($project_id);

        if (!$project instanceof Project) {
            throw new NotFoundException("The project was not found.");
        }

        $user = $userRepository->find($user_id);

        if (!$user instanceof User) {
            throw new NotFoundException($translator->trans("User not found.", [], null, $request->getLocale()), "user_not_found");
        }

        $this->denyAccessUnlessGranted(UserManagementVoter::SET_PROJECT, $user);

        $user->setProject($project);

        $manager->flush();

        $this->logInfo(LogActionType::USER_SETPROJECT, [
            "id" => $user_id,
            "project_id" => $project_id
        ]);

        return new Response("", Response::HTTP_NO_CONTENT);
    }

    /**
     * Установить проект пользователю
     *
     * @Route(
     *     path="/{user_id}/pbx-configuration",
     *     requirements={"user_id": "\d+"},
     *     methods={"GET", "PUT", "DELETE"}
     * )
     * @param int        $user_id
     * @param Request    $request
     * @param CommandBus $commandBus
     *
     * @return Response
     * @throws BadRequestException
     * @throws NotFoundException
     */
    public function pbxConfig(
        int        $user_id,
        Request    $request,
        CommandBus $commandBus
    ): Response
    {
        $input = new Input($request->request->all());
        $input->setParameter("user_id", $user_id);

        if ($request->getMethod() === "PUT") {
            return $commandBus->get("UserPBXConfigSave")->handle($input);
        } else if ($request->getMethod() === "GET") {
            return $commandBus->get("UserPBXConfigGet")->handle($input);
        } else if ($request->getMethod() === "DELETE") {
            return $commandBus->get("UserPBXConfigDelete")->handle(new Input(["user_id" => $user_id]));
        }
        throw new NotFoundException("HTTP Not Found");
    }
}
