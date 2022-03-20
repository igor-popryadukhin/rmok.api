<?php

namespace App\Controller\App;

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
 * Class StatusController
 *
 * @package App\Controller\App
 * @Route("/statuses")
 */
class StatusController extends AbstractController
{
    /**
     *
     * Список всех статусов организации
     *
     * @Route(
     *     methods={"GET"}
     * )
     *
     * @param Request    $request
     * @param CommandBus $commandBus
     *
     * @return JsonResponse
     */
    public function getAllStatuses(
        Request    $request,
        CommandBus $commandBus
    ): JsonResponse
    {
        $input = new Input();
        $input->setParameters($request->query->all());

        $data = $commandBus->get("StatusFind")
            ->setup($input)
            ->validate()
            ->handle()
            ->getData();

        return $this->json($data);
    }


    /**
     *
     * Список всех статусов организации
     *
     * @Route(
     *     path="/{id}",
     *     methods={"GET"}
     * )
     *
     * @param int                 $id
     * @param StatusRepository    $statusRepository
     * @param NormalizerInterface $normalizer
     *
     * @return JsonResponse
     * @throws ExceptionInterface
     * @throws NotFoundException
     */
    public function getById(
        int $id,
        StatusRepository $statusRepository,
        NormalizerInterface $normalizer
    ): JsonResponse
    {
        $status = $statusRepository->find($id);

        if (!$status instanceof Status) {
            throw new NotFoundException("Status not found", "status_not_found");
        }

        $statusesNormalized = $normalizer->normalize($status, null, [
            "group"
        ]);

        return $this->json($statusesNormalized);
    }
}
