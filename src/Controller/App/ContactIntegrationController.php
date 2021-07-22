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
     * @param Request                      $request
     * @param ContactIntegrationRepository $contactIntegrationRepository
     * @param NormalizerInterface          $normalizer
     *
     * @return JsonResponse
     * @throws ExceptionInterface
     */
    public function getIntegrations(
        Request                      $request,
        ContactIntegrationRepository $contactIntegrationRepository,
        NormalizerInterface          $normalizer,
        EntityManagerInterface       $entityManager
    ): JsonResponse
    {
        // Отключаю фильтрацию удалённых пользователей
        $entityManager->getFilters()->disable("user_is_deleted");
        $criteria = [
            "q" => $request->get("q", ""),
            "user_id" => (int)$request->get("user_id", 0),
            "project_id" => (int)$request->get("project_id", 0)
        ];
        $integrations = $contactIntegrationRepository
            ->get($criteria, [], (int)$request->get("offset", 0), (int)$request->get("count", 100));

        $contactsNormalized = $normalizer->normalize($integrations->getQuery()->getResult(), null);

        return $this->json([
            "meta" => [
                "type" => "array",
                "count" => $integrations->count()
            ],
            "data" => $contactsNormalized
        ]);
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
