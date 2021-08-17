<?php

namespace Src\Controller\App;

use Src\Classes\AbstractController;
use Src\Component\CommandBus\CommandBus;
use Src\Component\CommandBus\Input\Input;
use Src\Entity\Status;
use Src\Exception\Http\NotFoundException;
use Src\Repository\StatusRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Class StatusController
 *
 * @package Src\Controller\App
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
        if ($request->query->has("ids")) {
            // Выбрать только по идентификаторам
            return $commandBus->get("StatusGetByIds")
                ->handle(new Input([
                    "ids" => $request->get("ids")
                ]));
        }
        return $commandBus->get("StatusFind")->handle(new Input($request->query->all()));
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
