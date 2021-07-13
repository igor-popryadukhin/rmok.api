<?php

namespace Src\Controller\App;

use Src\Classes\AbstractController;
use Src\DBAL\LogActionType;
use Src\Entity\Contact;
use Src\Entity\Project;
use Src\Repository\ContactRepository;
use Src\Repository\CountryRepository;
use Src\Repository\StatusGroupRepository;
use Src\Repository\StatusRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Class DatabaseController
 *
 * @package Src\Controller\App
 * @Route("/database")
 */
class DatabaseController extends AbstractController
{
    /**
     * Возвращает список стран.
     *
     * @Route(
     *     path="/countries",
     *     methods={"GET"}
     * )
     * @param CountryRepository   $countryRepository
     * @param NormalizerInterface $normalizer
     *
     * @return JsonResponse
     * @throws ExceptionInterface
     */
    public function getCountries(
        CountryRepository $countryRepository,
        NormalizerInterface $normalizer
    ): JsonResponse
    {
        $countries = $countryRepository->findBy(["code" => ["RU", "KZ", "UA", "UZ", "KG", "BY"]],['name' => 'ASC']);
        $countriesNormalized = $normalizer->normalize($countries);
        return $this->json($countriesNormalized);
    }

    /**
     * @Route(
     *     path="/countries/codes",
     *     methods={"GET"}
     * )
     * @return JsonResponse
     */
    public function getCountryCodes()
    {
        $this->logInfo(LogActionType::DATABASE_GETCOUNTRYCODES);

        $codes = file_get_contents($this->getParameter("app.project_dir") . "/static/country-codes.json");
        return $this->json(json_decode($codes, true));
    }


    /**
     *
     * Список всех статусов организации
     *
     * @Route(
     *     path="/statuses",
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

        return $this->json([
            "meta" => [
                "type" => "array"
            ],
            "data" => $statusesNormalized
        ]);
    }
}
