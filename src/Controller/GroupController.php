<?php

namespace App\Controller;

use App\Entity\UserRole;
use App\Exception\Http\NotFoundException;
use App\Repository\UserGroupRepository;
use App\Repository\UserRoleRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Class GroupController
 * @package App\Controller
 * @Route("/groups")
 */
class GroupController extends AbstractController
{
    /**
     * @Route(methods={"GET"})
     * @param UserGroupRepository $userGroupRepository
     * @param NormalizerInterface $normalizer
     * @return JsonResponse
     * @throws ExceptionInterface
     */
    public function findGroups(UserGroupRepository $userGroupRepository, NormalizerInterface $normalizer)
    {
        $groups = $userGroupRepository->findAll();
        $groupsNormalized = $normalizer->normalize($groups, "json", [
            AbstractNormalizer::ATTRIBUTES => [
                "id",
                "name"
            ]
        ]);
        return $this->json($groupsNormalized);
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
