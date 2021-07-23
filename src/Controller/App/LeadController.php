<?php

namespace Src\Controller\App;

use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Exception;
use Src\Classes\AbstractController;
use Src\Classes\ObjectResult;
use Src\Classes\ProjectSettingsLead;
use Src\DBAL\LogActionType;
use Src\Entity\Project;
use Src\Exception\Http\BadRequestException;
use Src\Exception\Http\ForbiddenException;
use Src\Exception\Http\NotFoundException;
use Src\Repository\ContactRepository;
use Src\Validator\PropertyValidator\PropertyValidator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\Validator\Constraints as Assert;
use function Doctrine\ORM\QueryBuilder;

/**
 * Class LeadController
 *
 * @package Src\Controller\App
 * @Route("/leads")
 */
class LeadController extends AbstractController
{
    /**
     * @Route(
     *     methods={"GET"}
     * )
     * @param Request             $request
     * @param ContactRepository   $contactRepository
     * @param NormalizerInterface $normalizer
     *
     * @return JsonResponse
     * @throws ExceptionInterface
     * @throws ForbiddenException
     */
    public function getLeads(
        Request $request,
        ContactRepository $contactRepository,
        NormalizerInterface $normalizer
    ): JsonResponse
    {

        if (!$this->getUser()->getProject() instanceof Project) {
            throw new ForbiddenException("Проект не установлен", "no_project");
        }

        // Разрази меня гром, напишу запрос непосредственно в контроллере, так как это больше негде не используется
        // Почему я это делаю?

        $mainQB = $contactRepository->createQueryBuilder("c");

        $q = $request->get("q", "");
        if (!empty($q)) {
            $mainQB = $mainQB->orWhere("c.first_name like :first_name")->setParameter("first_name", "%$q%");
            $mainQB = $mainQB->orWhere("c.last_name like :last_name")->setParameter("last_name", "%$q%");
            $mainQB = $mainQB->orWhere("c.middle_name like :middle_name")->setParameter("middle_name", "%$q%");
            $mainQB = $mainQB->orWhere("c.notes like :notes")->setParameter("notes", "%$q%");
        }

        // И только текущего текущего пользователя
        $mainQB = $mainQB
            ->andWhere("c.owner = :user_id")
            ->setParameter("user_id", $this->getUser()->getId());

        // И только в организации текущего пользователя (почти бесполезен)
        $mainQB = $mainQB
            ->andWhere("c.organization = :organization_id")
            ->setParameter("organization_id", $this->getUser()->getOrganization()->getId());

        // И только текущего текущего проекта
        $mainQB = $mainQB
            ->andWhere("c.project = :project_id")
            ->setParameter("project_id", $this->getUser()->getProject()->getId());

        // И не показываем использованные (то есть мы уже им позвонили)
        $mainQB = $mainQB
            ->andWhere($mainQB->expr()->isNull("c.last_call_at"));

        try {
            $lastQueryCount = $mainQB
                ->select("count(c)")
                ->getQuery()
                ->enableResultCache(3600)
                ->getSingleScalarResult();
        } catch (NoResultException | NonUniqueResultException $e) {
            $lastQueryCount = 0;
        }

        $mainQB = $mainQB->select("c");
        $mainQB = $mainQB->orderBy("c.id", "ASC");

        $mainQB = $mainQB->setFirstResult($request->get("offset", 0));
        $mainQB = $mainQB->setMaxResults($request->get("count", 100));

        $contacts = new ObjectResult(
            $lastQueryCount,
            $mainQB->getQuery()->getResult()
        );

        $contactsNormalized = $normalizer->normalize($contacts->getData(), "", [
            "phones", "emails"
        ]);

        return $this->json([
            "meta" => [
                "type" => "array",
                "count" => $contacts->getCount()
            ],
            "data" => $contactsNormalized
        ]);
    }

    /**
     * @Route(
     *     path="/next",
     *     methods={"GET"}
     * )
     * @param Request           $request
     * @param ContactRepository $contactRepository
     * @param PropertyValidator $propertyValidator
     *
     * @return JsonResponse
     * @throws BadRequestException
     * @throws NonUniqueResultException
     * @throws NotFoundException
     */
    public function getNext(
        Request $request,
        ContactRepository $contactRepository,
        PropertyValidator $propertyValidator
    ): JsonResponse
    {
        $propertyValidator->validate($request->query->all(), [
            "contact_id" => [
                new Assert\Regex("/^\d+/")
            ]
        ]);

        $currentProject = $this->getUser()->getProject();

        if (!is_a($currentProject, Project::class)) {
            throw new Exception("Project not found");
        }

        $mainQB = $contactRepository->createQueryBuilder("c");
        $mainQB->select("c.id");

        $mainQB = $mainQB->andWhere("c.project = :project_id")
            ->setParameter("project_id", $currentProject->getId());

        $mainQB = $mainQB->andWhere("c.id > :contact_id")
            ->setParameter("contact_id", $request->get("contact_id"));

        $mainQB = $mainQB->andWhere("c.owner = :user_id")
            ->setParameter("user_id", $this->getUser()->getId());

        $mainQB = $mainQB
            ->andWhere($mainQB->expr()->isNull("c.last_call_at"));

        $mainQB = $mainQB->setMaxResults(1);

        try {
            $next_contact_id = $mainQB->getQuery()->getSingleScalarResult();
        } catch (NoResultException $exception) {
            throw new NotFoundException("Next Lead was not found");
        }

        $this->logInfo(LogActionType::LEAD_GETNEXT);

        return $this->json([
            "contact_id" => $next_contact_id
        ]);
    }

    /**
     *
     * Очередь Лидов с настраиваемой сортировкой
     *
     * @Route(
     *     path="/queue",
     *     methods={"GET"}
     * )
     * @param Request             $request
     * @param ContactRepository   $contactRepository
     * @param NormalizerInterface $normalizer
     *
     * @return JsonResponse
     * @throws ExceptionInterface
     * @throws ForbiddenException
     */
    public function getLeadsSmartSort(
        Request $request,
        ContactRepository $contactRepository,
        NormalizerInterface $normalizer): JsonResponse
    {

        // Проект текущего пользователя
        $currentProject = $this->getUser()->getProject();
        $ownerId = $this->getUser()->getId();
        $projectSettings = new ProjectSettingsLead();

        // Проверяем доступность по ID для тестов
        if (!$projectSettings->allowOperatorId($ownerId)) {
            throw new ForbiddenException("Раздел не доступен", "no_project");
        }

        if (!$currentProject instanceof Project) {
            throw new ForbiddenException("Проект не установлен", "no_project");
        }

        // Получаем настройки проекта для построения запросов
        $projectSettings = $projectSettings->getSettings($currentProject->getName());

        if (!$projectSettings) {
            throw new ForbiddenException("Параметры очередности проекта не установлены", "no_settings_project");
        }

        $contacts = $contactRepository->findSmartSortLeads([
            "owner_id" => $ownerId,
            "projectSettings" => $projectSettings,
            "project_id" => $currentProject->getId(),
            "offset" => $request->get("offset", 0),
            "count" => $request->get("count", 100),
        ]);

        $contactsNormalized = $normalizer->normalize($contacts->getData(), "json");

        return $this->json([
            "meta" => [
                "type" => "array",
                "count" => $contacts->getCount()
            ],
            "data" => $contactsNormalized
        ]);

    }
}
