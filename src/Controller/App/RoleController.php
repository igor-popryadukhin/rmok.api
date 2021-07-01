<?php

namespace Src\Controller\App;

use Doctrine\DBAL\ConnectionException;
use Doctrine\ORM\EntityManagerInterface;
use Src\Classes\AbstractController;
use Src\DBAL\LogActionType;
use Src\Entity\Permission;
use Src\Entity\UserRole;
use Src\Exception\Http\BadRequestException;
use Src\Exception\Http\NotFoundException;
use Src\Repository\UserRoleRepository;
use Src\Security\Voter\RoleVoter;
use Src\Validator\PropertyValidator\Constraints\RoleScheme;
use Src\Validator\PropertyValidator\PropertyValidator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Class RoleController
 *
 * @package Src\Controller\App
 * @Route("/roles")
 */
class RoleController extends AbstractController
{
    /**
     * @Route(methods={"GET"})
     * @param UserRoleRepository  $userRoleRepository
     * @param NormalizerInterface $normalizer
     *
     * @return JsonResponse
     * @throws ExceptionInterface
     */
    public function findRoles(UserRoleRepository $userRoleRepository, NormalizerInterface $normalizer): JsonResponse
    {
        $roles = $userRoleRepository->findAll();
        $rolesNormalized = $normalizer->normalize($roles);

        $this->logInfo(LogActionType::ROLE_FINDROLES);

        return $this->json($rolesNormalized);
    }

    /**
     * @Route(
     *     path="/{role_id}",
     *     requirements={"role_id": "\w+"},
     *     methods={"GET"}
     * )
     * @param string              $role_id
     * @param UserRoleRepository  $userRoleRepository
     * @param NormalizerInterface $normalizer
     *
     * @return JsonResponse
     * @throws ExceptionInterface
     * @throws NotFoundException
     */
    public function getById(string $role_id, UserRoleRepository $userRoleRepository, NormalizerInterface $normalizer): JsonResponse
    {
        $role = $userRoleRepository->find($role_id);

        $this->denyAccessUnlessGranted(RoleVoter::VIEW, $role, "У вас не достаточно привилегий для просмотра роли");

        if (!$role instanceof UserRole) {
            throw new NotFoundException("Role not found.", "role_not_found");
        }

        $roleNormalized = $normalizer->normalize($role, "json", [
            "permissions"
        ]);

        $this->logInfo(LogActionType::ROLE_GETBYID, [
            "id" => $role_id
        ]);

        return $this->json($roleNormalized);
    }


    /**
     * @Route(
     *     requirements={"role_id": "\w+"},
     *     methods={"POST"}
     * )
     * @param Request                $request
     * @param EntityManagerInterface $entityManager
     * @param PropertyValidator      $validator
     *
     * @return Response
     * @throws BadRequestException
     */
    public function create(
        Request $request,
        EntityManagerInterface $entityManager,
        PropertyValidator $validator
    ): Response
    {
        $validator->validate($request->request->all(), RoleScheme::class, [
            "create"
        ]);

        $role = new UserRole();
        $role->setName($request->get("name"));
        $role->setUse($request->get("use"));
        $role->setOrganization($this->getUser()->getOrganization());

        // Устанавливаю разрешения
        foreach ($request->get("permissions", []) as $permission) {
            $role->getPermissions()->add(new Permission($permission, $role));
        }

        $this->denyAccessUnlessGranted(RoleVoter::CREATE, $role, "You do not have sufficient rights to perform this action");

        $entityManager->persist($role);
        $entityManager->flush();

        $this->logInfo(LogActionType::ROLE_CREATE, [
            "id" => $role->getId()
        ]);

        return $this->json([
            "id" => $role->getId()
        ], Response::HTTP_CREATED);
    }


    /**
     * @Route(
     *     path="/{role_id}",
     *     requirements={"role_id": "\w+"},
     *     methods={"PATCH"}
     * )
     * @param int                    $role_id
     * @param Request                $request
     * @param UserRoleRepository     $userRoleRepository
     * @param EntityManagerInterface $entityManager
     * @param PropertyValidator      $validator
     *
     * @return Response
     * @throws BadRequestException
     * @throws ConnectionException
     * @throws NotFoundException
     */
    public function edit(
        int $role_id,
        Request $request,
        UserRoleRepository $userRoleRepository,
        EntityManagerInterface $entityManager,
        PropertyValidator $validator
    ): Response
    {
        $validator->validate($request->request->all(), RoleScheme::class);

        $role = $userRoleRepository->findOneBy([
            "id" => $role_id,
            "organization" => $this->getUser()->getOrganization()->getId()
        ]);

        if (!$role instanceof UserRole) {
            throw new NotFoundException("Role not found.", "role_not_found");
        }

        $this->denyAccessUnlessGranted(RoleVoter::EDIT, $role, "You do not have sufficient rights to perform this action");

        $entityManager->getConnection()->beginTransaction();

        $role->setName($request->get("name", $role->getName()));

        // Аннулировать все предыдущие разрешения, далее установим новые
        $role->getPermissions()->map(function ($e) use ($entityManager) {
            $entityManager->remove($e);
        });
        $entityManager->flush();

        // Устанавливаю новые разрешения
        foreach ($request->get("permissions", []) as $permission) {
            $role->getPermissions()->add(new Permission($permission, $role));
        }

        $entityManager->flush();
        $entityManager->getConnection()->commit();

        $this->logInfo(LogActionType::ROLE_EDIT, [
            "id" => $role_id
        ]);

        return new Response("", Response::HTTP_NO_CONTENT);
    }


    /**
     * @Route(
     *     path="/{role_id}",
     *     requirements={"role_id": "\w+"},
     *     methods={"DELETE"}
     * )
     * @param string                 $role_id
     * @param UserRoleRepository     $userRoleRepository
     * @param EntityManagerInterface $entityManager
     *
     * @return Response
     * @throws NotFoundException
     */
    public function delete(
        string $role_id,
        UserRoleRepository $userRoleRepository,
        EntityManagerInterface $entityManager
    ): Response
    {
        $role = $userRoleRepository->findOneBy([
            "id" => $role_id,
            "organization" => $this->getUser()->getOrganization()->getId()
        ]);

        if (!$role instanceof UserRole) {
            throw new NotFoundException("Role not found.", "role_not_found");
        }

        $entityManager->remove($role);
        $entityManager->flush();

        $this->logInfo(LogActionType::ROLE_DELETE, [
            "id" => $role_id
        ]);

        return new Response("", Response::HTTP_NO_CONTENT);
    }
}
