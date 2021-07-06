<?php

namespace Src\Controller\App;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Src\Classes\AbstractController;
use Src\Classes\Functions;
use Src\Classes\Helper;
use Src\DBAL\LogActionType;
use Src\DTO\ContactRepositoryFindContactsParams;
use Src\Entity\Contact;
use Src\Entity\ContactTag;
use Src\Exception\Http\BadRequestException;
use Src\Exception\Http\ConflictException;
use Src\Exception\Http\UnprocessableEntity;
use Src\Repository\ContactRepository;
use Src\Repository\ContactTagRepository;
use Src\Validator\PropertyValidator\Constraints\ContactTagScheme;
use Src\Validator\PropertyValidator\PropertyValidator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Class ContactController
 *
 * @package Src\Controller\App
 * @Route("/contacts")
 */
class ContactTagController extends AbstractController
{

    /**
     * Лимит на переназначение тегов
     */
    private const LIMIT_TRANSFER_CONTACTS = 10000;

    /**
     * @Route(
     *     path="/tags",
     *     methods={"GET"}
     * )
     * @param Request              $request
     * @param ContactTagRepository $contactTagRepository
     * @param NormalizerInterface  $normalizer
     *
     * @return JsonResponse
     * @throws ExceptionInterface
     */
    public function getTags(
        Request $request,
        ContactTagRepository $contactTagRepository,
        NormalizerInterface $normalizer
    ): JsonResponse
    {
        $count_result = 0;

        // tag_ids - имеет приоритет
        if ($request->query->has("tag_ids")) {
            $tag_ids = Functions::explode(",", $request->get("tag_ids"), PHP_INT_MAX, ["trim", "intval"]);
            $tags = $contactTagRepository->findBy(["id" => $tag_ids]);
            $count_result = count($tags);
        } else {
            $paginator = $contactTagRepository->findTags(
                $request->get("q", ""),
                $request->get("offset", 0),
                $request->get("count", 100)
            );

            $tags = $paginator->getQuery()->getResult();
            $count_result = $paginator->count();
        }

        $tagsNormalized = $normalizer->normalize($tags, "json", [
            AbstractNormalizer::ATTRIBUTES => [
                "id",
                "name",
                "color"
            ]]);

        $this->logInfo(LogActionType::CONTACTTAG_GETTAGS);

        return $this->json([
            "meta" => [
                "count" => $count_result
            ],
            "data" => $tagsNormalized
        ]);
    }

    /**
     * @Route(
     *     path="/tags",
     *     methods={"POST"}
     * )
     * @param Request                $request
     * @param EntityManagerInterface $manager
     * @param PropertyValidator      $propertyValidator
     * @param ContactTagRepository   $contactTagRepository
     *
     * @return Response
     * @throws UnprocessableEntity|BadRequestException
     */
    public function createTag(
        Request $request,
        EntityManagerInterface $manager,
        PropertyValidator $propertyValidator,
        ContactTagRepository $contactTagRepository
    ): Response
    {

        // Проверяю входящие данные
        $propertyValidator->validate($request->request->all(), ContactTagScheme::class);

        $tagName = $request->get("name");
        $color = $request->get("color");

        // Проверка на уникальность. UNIQ в entity не добавить т.к. в разных
        // организациях могут быть одинаковые имена.
        if ($contactTagRepository->findOneBy(["name" => $tagName])) {
            throw new UnprocessableEntity("Tag \"{$tagName}\" not unique", "tag_not_unique");
        }

        // Создания новых тегов
        $tags = new ContactTag();
        $tags->setName($tagName);
        $tags->setColor($color);
        $tags->setOrganization($this->getUser()->getOrganization());

        $manager->persist($tags);
        $manager->flush();

        $this->logInfo(LogActionType::CONTACTTAG_CREATETAG);

        return $this->json([
            "id" => $tags->getId()
        ], Response::HTTP_CREATED);
    }

    /**
     * Массовая установка тегов для контактов
     *
     * @Route(
     *     path="/tags/set",
     *     methods={"POST"}
     * )
     * @param Request                $request
     * @param ContactRepository      $contactRepository
     * @param ContactTagRepository   $contactTagRepository
     *
     * @param EntityManagerInterface $entityManager
     *
     * @return Response
     * @throws ConflictException
     * @throws UnprocessableEntity
     */
    public function setTags(
        Request $request,
        ContactRepository $contactRepository,
        ContactTagRepository $contactTagRepository,
        EntityManagerInterface $entityManager
    ): Response
    {

        $target_tags = new ArrayCollection($contactTagRepository->findBy([
            "id" => $request->get("tag_ids")
        ], [], 100));

        if ($target_tags->count() == 0) {
            throw new ConflictException("The target tags are not available.", "tags_unavailable");
        }

        if (count((array)$request->get("contact_ids", [])) > 0) {
            // Если передали не пустой массив
            $target_contacts = new ArrayCollection($contactRepository->findBy([
                "id" => (array)$request->get("contact_ids", [])
            ], [], self::LIMIT_TRANSFER_CONTACTS)); // Не более 10000
        } else {
            // Если передали пустой массив
            $params = new ContactRepositoryFindContactsParams();
            $params->count_amount = false; // Говорим, что нам не нужно считать количество возвращаемых элементов.
            $params->count = self::LIMIT_TRANSFER_CONTACTS; // Физически не более 10 000 тыс. TODO: Могут быть проблемы, так как фактически будет создано 10 000 тыс объектов.

            // Фильтры для скрытых записей.
            if ($request->request->has("filters")) {
                $filters = $request->get("filters");

                if (isset($filters["tasks"])) {
                    $params->task = $filters["tasks"];
                }

                if (isset($filters["project_id"])) {
                    $params->project_ids[] = $filters["project_id"];
                }

                if (isset($filters["responsible_id"])) {
                    $params->users_ids[] = $filters["responsible_id"];
                }

                if (isset($filters["last_call_at"])) {
                    $params->last_call_at = $filters["last_call_at"];
                }

                if (isset($filters["call_up"])) {
                    $params->call_up = $filters["call_up"];
                }

                if (isset($filters["contact_created_at"])) {
                    $params->created_at = Helper::unixtimeToDatePeriod($filters["contact_created_at"]);
                }

                if (isset($filters["tag_ids"])) {
                    $params->tag_ids = Functions::explode(",", $filters["tag_ids"], PHP_INT_MAX, ["trim", "intval"]);
                }

                if (isset($filters["status_ids"])) {
                    $params->status_ids = Functions::explode(",", $filters["status_ids"], PHP_INT_MAX, ["trim", "intval"]);
                }
            }

            $target_contacts = new ArrayCollection($contactRepository->findContacts($params)->getQuery()->getResult());
        }


        if ($target_contacts->count() == 0) {
            throw new ConflictException("The target contacts are not available.", "contacts_unavailable");
        }

        /**
         * В цикле реализован механизм установки тегов контактам.
         *
         * @var Contact $target_contact
         */
        foreach ($target_contacts as $target_contact) {

            // Устанавливаю нового владельца контакта.
            $target_contact->getTags()->clear();
            $target_contact->setTags($target_tags);
        }

        try {
            $entityManager->flush();
        } catch (Exception $exception) {
            throw new UnprocessableEntity("Something went wrong while installing tags.", "conflict");
        }

        $this->logInfo(LogActionType::CONTACTTAG_SETTAGS);

        return $this->json([
            "count" => $target_contacts->count() // Установлено тегов
        ]);
    }

}
