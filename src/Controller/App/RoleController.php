<?php

namespace App\Controller\App;

use Doctrine\ORM\EntityManagerInterface;
use App\Classes\AbstractController;
use App\Component\CommandBus\CommandBus;
use App\Component\CommandBus\Input\Input;
use App\DBAL\LogActionType;
use App\Entity\Permission;
use App\Entity\UserRole;
use App\Exception\Http\BadRequestException;
use App\Exception\Http\NotFoundException;
use App\Repository\UserRoleRepository;
use App\Security\Voter\SystemVoter;
use App\Validator\PropertyValidator\Constraints\RoleScheme;
use App\Validator\PropertyValidator\PropertyValidator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Class RoleController
 *
 * @package App\Controller\App
 * @Route("/roles")
 */
class RoleController extends AbstractController
{
    /**
     * @Route(methods={"GET"})
     * @param Request                                                      $request
     * @param CommandBus                                                   $commandBus
     * @param \Symfony\Component\Serializer\Normalizer\NormalizerInterface $normalizer
     *
     * @return JsonResponse
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    public function getRoles(
        Request $request,
        CommandBus $commandBus,
        NormalizerInterface $normalizer
    ): JsonResponse
    {
        /** @var \Doctrine\ORM\Tools\Pagination\Paginator $paginator */
        $paginator =  $commandBus->get("RoleGet")
            ->setup(new Input($request->query->all()))
            ->validate()
            ->handle()
            ->getData();

        return $this->json([
            "meta" => [
                "count" => $paginator->count()
            ],
            "data" => $normalizer->normalize($paginator->getQuery()->getResult())
        ]);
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

        if (!$role instanceof UserRole) {
            throw new NotFoundException("Role not found.", "role_not_found");
        }

        $roleNormalized = $normalizer->normalize($role, "json", [
            "permissions"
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
        $this->denyAccessUnlessGranted(SystemVoter::EDIT_ROLE);

        $validator->validate($request->request->all(), RoleScheme::class, [
            "create"
        ]);

        $role = new UserRole();
        $role->setName($request->get("name"));
        // TODO: ROLE_FIX
        // $role->setUse($request->get("use"));
        $role->setOrganization($this->getUser()->getOrganization());

        // Устанавливаю разрешения
        // TODO: ROLE_FIX
        foreach ($request->get("permissions", []) as $permission) {
            $role->getValue()->add(new Permission($permission, $role));
        }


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
     * @param int                                  $role_id
     * @param Request                              $request
     * @param \App\Component\CommandBus\CommandBus $commandBus
     *
     * @return Response
     */
    public function edit(
        int        $role_id,
        Request    $request,
        CommandBus $commandBus
    ): Response
    {
        $input = new Input($request->request->all());
        $input->setParameter("role_id", $role_id);

        $commandBus
            ->get("RoleEdit")
            ->setup($input)
            ->validate()
            ->handle();

        return new Response();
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
