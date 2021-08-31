<?php

namespace Src\Controller\App;

use Src\Classes\AbstractController;
use Src\Component\CommandBus\CommandBus;
use Src\Component\CommandBus\Input\Input;
use Src\Entity\Project;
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
            $data = $commandBus->get("StatusGetByIds")
                ->setup(new Input([
                    "ids" => $request->get("ids")
                ]))
                ->handle()
                ->getData();

            return $this->json($data);
        }

        $input = new Input($request->query->all());

        if (!($this->isGranted('ROLE_ADMIN') && $this->isGranted('ROLE_RCC'))) {

            if ($this->getUser()->getProject() instanceof Project) {
                // Переопределить параметр проекта если оператор
                $input->setParameter("project_id", $this->getUser()->getProject()->getId());
            } else {
                return $this->json([]); // Пустой массив, если нет проекта.
            }

        }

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
