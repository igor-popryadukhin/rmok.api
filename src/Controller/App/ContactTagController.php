<?php

namespace Src\Controller\App;

use Doctrine\ORM\EntityManagerInterface;
use Src\Classes\AbstractController;
use Src\Classes\Functions;
use Src\DBAL\LogActionType;
use Src\Entity\ContactTag;
use Src\Exception\Http\BadRequestException;
use Src\Exception\Http\UnprocessableEntity;
use Src\Message\AssignTagsForContacts;
use Src\Repository\ContactTagRepository;
use Src\Validator\PropertyValidator\Constraints\ContactTagScheme;
use Src\Validator\PropertyValidator\PropertyValidator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;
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
     * Массовая установка тегов для контактов.
     *
     * @Route(
     *     path="/tags/set",
     *     methods={"POST"}
     * )
     * @param \Symfony\Component\HttpFoundation\Request        $request
     * @param \Symfony\Component\Messenger\MessageBusInterface $messageBus
     *
     * @return Response
     */
    public function setTags(
        Request             $request,
        MessageBusInterface $messageBus
    ): Response
    {
        $contactIds = $request->get("contact_ids", []);
        $tagIds = $request->get("tag_ids", []);

        $messageBus->dispatch(new AssignTagsForContacts($tagIds, $contactIds, $this->getUser()->getId()));

        return new Response("", Response::HTTP_ACCEPTED);
    }

}
