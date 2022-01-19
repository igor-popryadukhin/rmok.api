<?php

namespace App\Controller\App;

use App\Classes\AbstractController;
use App\Classes\Functions;
use App\Component\CommandBus\CommandBus;
use App\Component\CommandBus\Input\Input;
use App\Exception\Http\BadRequestException;
use App\Exception\Http\UnprocessableEntity;
use App\Repository\ContactTagRepository;
use App\Validator\PropertyValidator\PropertyValidator;
use Doctrine\ORM\EntityManagerInterface;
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
 * @package App\Controller\App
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

        if (count($tagsNormalized) > 0) {
            array_unshift($tagsNormalized, [
                "id" => 0,
                "name" => "Без тега",
                "color"=> "black"
            ]);
        }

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
        CommandBus $commandBus
    ): Response
    {
        return $this->json($commandBus
            ->get("ContactCreateTag")
            ->setup(new Input($request->request->all()))
            ->validate()
            ->handle()
        , Response::HTTP_CREATED);
    }

    /**
     * Массовая установка тегов для контактов.
     *
     * @Route(
     *     path="/tags/set",
     *     methods={"POST"}
     * )
     * @param \App\Component\CommandBus\CommandBus      $commandBus
     * @param \Symfony\Component\HttpFoundation\Request $request
     *
     * @return Response
     */
    public function setTags(CommandBus $commandBus, Request $request): Response
    {
        $commandBus
            ->get("ContactAssignTags")
            ->setup(new Input($request->request->all()))
            ->validate()
            ->handle();

        return new Response("", Response::HTTP_ACCEPTED);
    }

}
