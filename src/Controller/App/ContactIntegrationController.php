<?php

namespace Src\Controller\App;

use Doctrine\ORM\EntityManagerInterface;
use Src\Classes\AbstractController;
use Src\Component\CommandBus\CommandBus;
use Src\Component\CommandBus\Input\Input;
use Src\Entity\ContactIntegration;
use Src\Exception\Http\BadRequestException;
use Src\Exception\Http\NotFoundException;
use Src\Repository\ContactIntegrationRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 *
 * @Route("/contacts/integrations")
 */
class ContactIntegrationController extends AbstractController
{
    /**
     * @Route(
     *     methods={"GET"}
     * )
     * @param Request                              $request
     * @param \Src\Component\CommandBus\CommandBus $commandBus
     *
     * @return JsonResponse
     * @throws \Src\Exception\Http\BadRequestException
     */
    public function getIntegrations(
        Request    $request,
        CommandBus $commandBus
    ): JsonResponse
    {
        return $commandBus->get("ContactIntegrationGet")->handle(new Input($request->query->all()));
    }

    /**
     * @Route(
     *     path="/projects/{project_id}/users/{user_id}/add",
     *     methods={"GET"}
     * )
     * @param int        $project_id
     * @param int        $user_id
     * @param CommandBus $commandBus
     *
     * @return Response
     * @throws BadRequestException
     */
    public function add(int $project_id, int $user_id, CommandBus $commandBus): Response
    {
        $input = new Input();
        $input->setParameters([
            "project_id" => $project_id,
            "user_id" => $user_id
        ]);

        return $commandBus->get("ContactIntegrationAdd")->handle($input);
    }

    /**
     * @Route(
     *     path="/{id}",
     *     methods={"PATCH"}
     * )
     * @param int                          $id
     * @param Request                      $request
     * @param ContactIntegrationRepository $contactIntegrationRepository
     * @param EntityManagerInterface       $entityManager
     *
     * @return Response
     * @throws NotFoundException
     */
    public function edit(
        int                          $id,
        Request                      $request,
        ContactIntegrationRepository $contactIntegrationRepository,
        EntityManagerInterface       $entityManager
    ): Response
    {
        $integration = $contactIntegrationRepository->find($id);

        if (!$integration instanceof ContactIntegration) {
            throw new NotFoundException("Integration not found", "integration_not_found");
        }

        $integration->setLimitContact($request->get("limit", $integration->getLimitContact()));

        $entityManager->flush();

        return new Response("", Response::HTTP_NO_CONTENT);
    }

    /**
     * @Route(
     *     path="/{id}/active/{state}",
     *     methods={"GET"}
     * )
     * @param int                          $id
     * @param int                          $state
     * @param ContactIntegrationRepository $contactIntegrationRepository
     * @param EntityManagerInterface       $entityManager
     *
     * @return Response
     * @throws NotFoundException
     */
    public function setActive(
        int                          $id,
        int                          $state,
        ContactIntegrationRepository $contactIntegrationRepository,
        EntityManagerInterface       $entityManager
    ): Response
    {
        $integrations = $contactIntegrationRepository->find($id);

        if (!$integrations instanceof ContactIntegration) {
            throw new NotFoundException("The requested integration was not found.");
        }

        $integrations->setActive((boolean)$state);
        $entityManager->flush();

        return new Response("", Response::HTTP_OK);
    }
}
