<?php

namespace Src\Controller\App;

use Src\Classes\AbstractController;
use Src\DBAL\LogActionType;
use Src\Entity\Contact;
use Src\Entity\Project;
use Src\Entity\Status;
use Src\Exception\Http\NotFoundException;
use Src\Repository\ContactRepository;
use Src\Repository\StatusGroupRepository;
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
     * @param Request               $request
     * @param StatusRepository      $statusRepository
     * @param StatusGroupRepository $statusGroupRepository
     * @param ContactRepository     $contactRepository
     * @param NormalizerInterface   $normalizer
     *
     * @return JsonResponse
     * @throws ExceptionInterface
     */
    public function getAllStatuses(
        Request $request,
        StatusRepository $statusRepository,
        StatusGroupRepository $statusGroupRepository,
        ContactRepository $contactRepository,
        NormalizerInterface $normalizer
    ): JsonResponse
    {
        $project_id = 0;
        if ($request->query->has("project_id")) {
            $project_id = (integer)$request->get("project_id");
        } else if ($request->query->has("contact_id")) {
            // Опционально
            $contact = $contactRepository->findOneBy(["id" => $request->get("contact_id", 0)]);
            if ($contact instanceof Contact) {
                if ($contact->getProject() instanceof Project) {
                    $project_id = $contact->getProject()->getId();
                }
            }
        } else {
            if ($this->getUser()->getProject() instanceof Project) {
                $project_id = $this->getUser()->getProject()->getId();
            }
        }

        if ((boolean)$request->get("group", false)) {
            $statuses = $statusGroupRepository->findByProjectId($project_id);
        } else {
            $statuses = $statusRepository->findByProjectId($project_id);
        }

        $statusesNormalized = $normalizer->normalize($statuses, null, [
            "group"
        ]);

        $this->logInfo(LogActionType::STATUS_GETALLSTATUSES);

        return $this->json([
            "meta" => [
                "type" => "array"
            ],
            "data" => $statusesNormalized
        ]);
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

        $this->logInfo(LogActionType::STATUS_GETBYID, [
            "id" => $id
        ]);

        return $this->json($statusesNormalized);
    }
}
