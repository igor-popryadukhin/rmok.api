<?php

namespace App\Controller;

use App\Classes\AbstractController;
use App\Component\CommandBus\CommandBus;
use App\Component\CommandBus\Input\Input;
use App\Entity\Status;
use App\Exception\Http\NotFoundException;
use App\Repository\StatusRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Class StatusController.
 */
#[Route(path: '/statuses')]
class StatusController extends AbstractController
{
    /**
     * Список всех статусов организации.
     */
    #[Route(
        methods: ['GET']
    )]
    public function getAllStatuses(
        Request $request,
        CommandBus $commandBus
    ): JsonResponse {
        $data = $commandBus->get('StatusFind')
            ->setup(new Input($request->query->all()))
            ->validate()
            ->handle()
            ->getData();

        return $this->json($data);
    }

    /**
     * Список всех статусов организации.
     *
     * @throws ExceptionInterface
     * @throws NotFoundException
     */
    #[Route(path: '/{id}', methods: ['GET'])]
    public function getById(
        int $id,
        StatusRepository $statusRepository,
        NormalizerInterface $normalizer
    ): JsonResponse {
        $status = $statusRepository->find($id);

        if (!$status instanceof Status) {
            throw new NotFoundException('Status not found', 'status_not_found');
        }

        $statusesNormalized = $normalizer->normalize($status, null, [
            'group',
        ]);

        return $this->json($statusesNormalized);
    }
}
