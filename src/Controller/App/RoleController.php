<?php

namespace Src\Controller\App;

use Src\Entity\UserRole;
use Src\Exception\Http\NotFoundException;
use Src\Repository\UserRoleRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Class RoleController
 * @package Src\Controller\App
 * @Route("/roles")
 */
class RoleController extends AbstractController
{
    /**
     * @Route(methods={"GET"})
     * @param UserRoleRepository $userRoleRepository
     * @param NormalizerInterface $normalizer
     * @return JsonResponse
     * @throws ExceptionInterface
     */
    public function findRoles(UserRoleRepository $userRoleRepository, NormalizerInterface $normalizer)
    {
        $roles = $userRoleRepository->findAll();
        $rolesNormalized = $normalizer->normalize($roles, "json", [
            AbstractNormalizer::ATTRIBUTES => [
                "id",
                "name",
                "attributes"
            ]
        ]);
        return $this->json($rolesNormalized);
    }

    /**
     * @Route(
     *     path="/{role_id}",
     *     requirements={"role_id": "\w+"},
     *     methods={"GET"}
     * )
     * @param string $role_id
     * @param UserRoleRepository $userRoleRepository
     * @param NormalizerInterface $normalizer
     * @return JsonResponse
     * @throws ExceptionInterface
     * @throws NotFoundException
     */
    public function getRoleById(string $role_id, UserRoleRepository $userRoleRepository, NormalizerInterface $normalizer)
    {
        $role = $userRoleRepository->find($role_id);

        if (!$role instanceof UserRole) {
            throw new NotFoundException("Role not found.", "role_not_found");
        }

        $roleNormalized = $normalizer->normalize($role, "json", [
            AbstractNormalizer::ATTRIBUTES => [
                "id",
                "name",
                "attributes"
            ]
        ]);

        return $this->json($roleNormalized);
    }
}
