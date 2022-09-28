<?php

namespace App\Controller;

use App\Classes\AbstractController;
use App\Component\CommandBus\CommandBus;
use App\Component\CommandBus\Input\Input;
use App\Entity\ContactIntegration;
use App\Exception\Http\NotFoundException;
use App\Repository\ContactIntegrationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route(path: '/contacts/integrations')]
class ContactIntegrationController extends AbstractController
{
    #[Route(methods: ['GET'])]
    public function getIntegrations(
        Request $request,
        CommandBus $commandBus
    ): JsonResponse {
        return $this->json(
            $commandBus
            ->get('ContactIntegrationGet')
            ->setup(new Input($request->query->all()))
            ->validate()
            ->handle()
            ->getData()
        );
    }

    #[Route(path: '/projects/{project_id}/users/{user_id}/add', methods: ['GET'])]
    public function add(int $project_id, int $user_id, CommandBus $commandBus): Response
    {
        $input = new Input();
        $input->setParameters([
            'project_id' => $project_id,
            'user_id' => $user_id,
        ]);

        return $this->json(
            $commandBus
            ->get('ContactIntegrationAdd')
            ->setup($input)
            ->validate()
            ->handle()
            ->getData()
        );
    }

    /**
     * @throws NotFoundException
     */
    #[Route(path: '/{id}', methods: ['PATCH'])]
    public function edit(
        int $id,
        Request $request,
        ContactIntegrationRepository $contactIntegrationRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $integration = $contactIntegrationRepository->find($id);

        if (!$integration instanceof ContactIntegration) {
            throw new NotFoundException('Integration not found', 'integration_not_found');
        }

        $integration->setLimitContact($request->get('limit', $integration->getLimitContact()));

        $entityManager->flush();

        return new Response('', Response::HTTP_NO_CONTENT);
    }

    /**
     * @throws NotFoundException
     */
    #[Route(path: '/{id}/active/{state}', methods: ['GET'])]
    public function setActive(
        int $id,
        int $state,
        ContactIntegrationRepository $contactIntegrationRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $integrations = $contactIntegrationRepository->find($id);

        if (!$integrations instanceof ContactIntegration) {
            throw new NotFoundException('The requested integration was not found.');
        }

        $integrations->setActive((bool) $state);
        $entityManager->flush();

        return new Response('', Response::HTTP_OK);
    }
}
