<?php

namespace App\Controller\App;

use App\Classes\AbstractController;
use App\Component\CommandBus\CommandBus;
use App\Component\CommandBus\Input\Input;
use App\DBAL\LogActionType;
use App\Entity\Role;
use App\Exception\Http\BadRequestException;
use App\Exception\Http\NotFoundException;
use App\Repository\RoleRepository;
use App\Security\Voter\SystemVoter;
use App\Validator\PropertyValidator\Constraints\RoleScheme;
use App\Validator\PropertyValidator\PropertyValidator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Class RoleController
 *
 * @package App\Controller\App
 * @Route("/roles")
 */
class RoleController extends AbstractController
{
    /**
     * Возвращает список ролей.
     *
     * @Route(methods={"GET"})
     * @param Request    $request
     * @param CommandBus $commandBus
     *
     * @return JsonResponse
     */
    public function getRoles(
        Request $request,
        CommandBus $commandBus
    ): JsonResponse
    {
        return $this->json($commandBus->get("RoleGet")
            ->setup(new Input($request->query->all()))
            ->validate()
            ->handle()
            ->getData());
    }

    /**
     * @Route(
     *     path="/{id}",
     *     requirements={"id": "\d+"},
     *     methods={"GET"}
     * )
     * @param string                               $id
     * @param \App\Component\CommandBus\CommandBus $commandBus
     *
     * @return JsonResponse
     */
    public function getById(
        string $id,
        CommandBus $commandBus
    ): JsonResponse
    {
        return $this->json($commandBus->get("RoleGetById")
            ->setup(new Input(["id" => $id]))
            ->validate()
            ->handle()
            ->getData());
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

        $role = new Role();
        $role->setName($request->get("name"));
        // TODO: ROLE_FIX
        // $role->setUse($request->get("use"));
        $role->setOrganization($this->getUser()->getOrganization());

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
     *     path="/{id}",
     *     requirements={"id": "\d+"},
     *     methods={"PATCH"}
     * )
     * @param int                                  $id
     * @param Request                              $request
     * @param \App\Component\CommandBus\CommandBus $commandBus
     *
     * @return Response
     */
    public function edit(
        int        $id,
        Request    $request,
        CommandBus $commandBus
    ): Response
    {
        $input = new Input($request->request->all());
        $input->setParameter("id", $id);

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
     * @param RoleRepository         $userRoleRepository
     * @param EntityManagerInterface $entityManager
     *
     * @return Response
     * @throws NotFoundException
     */
    public function delete(
        string                 $role_id,
        RoleRepository         $userRoleRepository,
        EntityManagerInterface $entityManager
    ): Response
    {
        $role = $userRoleRepository->findOneBy([
            "id" => $role_id,
            "organization" => $this->getUser()->getOrganization()->getId()
        ]);

        if (!$role instanceof Role) {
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
