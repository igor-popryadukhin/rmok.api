<?php

namespace Src\Controller\App;

use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Src\Classes\AbstractController;
use Src\DBAL\UserStatusType;
use Src\Entity\Contact;
use Src\Entity\Organization;
use Src\Entity\Project;
use Src\Entity\User;
use Src\Entity\UserGroup;
use Src\Entity\UserPBXConfig;
use Src\Entity\UserRole;
use Src\Exception\Http\BadRequestException;
use Src\Exception\Http\ForbiddenException;
use Src\Exception\Http\NotFoundException;
use Src\Exception\Http\UnprocessableEntity;
use Src\Repository\ContactRepository;
use Src\Repository\OrganizationRepository;
use Src\Repository\ProjectRepository;
use Src\Repository\UserGroupRepository;
use Src\Repository\UserRepository;
use Src\Repository\UserRoleRepository;
use Src\Security\Voter\UserVoter;
use Src\Validator\PropertyValidator\Constraints\UserScheme;
use Src\Validator\PropertyValidator\Constraints\UserSearchScheme;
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
 *
 */
class UserScheduleController extends AbstractController
{
    /**
     * @Route(
     *     path="/users/{id}/schedule",
     *     requirements={"id": "\d+"},
     *     methods={"GET"}
     *   )
     * @param int            $id
     * @param UserRepository $userRepository
     *
     * @return JsonResponse
     * @throws NotFoundException
     */
    public function getSchedule(
        int $id,
        UserRepository $userRepository
    ): Response
    {
        $user = $userRepository->find($id);

        if (!$user instanceof User) {
            throw new NotFoundException("User not found.", "user_not_found");
        }

        return $this->json($user->getSchedule() ?? []);
    }

    /**
     * @Route(
     *     path="/users/{id}/schedule",
     *     requirements={"id": "\d+"},
     *     methods={"PATCH"}
     *   )
     * @param int                    $id
     * @param Request                $request
     * @param UserRepository         $userRepository
     * @param EntityManagerInterface $entityManager
     *
     * @return Response
     * @throws NotFoundException
     */
    public function setSchedule(
        int $id,
        Request $request,
        UserRepository $userRepository,
        EntityManagerInterface $entityManager
    ): Response
    {
        $user = $userRepository->find($id);

        if (!$user instanceof User) {
            throw new NotFoundException("User not found.", "user_not_found");
        }

        $user->setSchedule(json_decode($request->getContent()));
        $entityManager->flush();

        return new Response("");
    }
}
