<?php

namespace App\Controller;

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
 * Class ContactController.
 */
#[Route(path: '/contacts')]
class ContactTagController extends AbstractController
{
    /**
     * Лимит на переназначение тегов.
     */
    private const LIMIT_TRANSFER_CONTACTS = 10000;

    /**
     * @throws ExceptionInterface
     */
    #[Route(path: '/tags', methods: ['GET'])]
    public function getTags(
        Request $request,
        ContactTagRepository $contactTagRepository,
        NormalizerInterface $normalizer
    ): JsonResponse {
        $count_result = 0;

        // tag_ids - имеет приоритет
        if ($request->query->has('tag_ids')) {
            $tag_ids = Functions::explode(',', $request->get('tag_ids'), PHP_INT_MAX, ['trim', 'intval']);
            $tags = $contactTagRepository->findBy(['id' => $tag_ids]);
            $count_result = count($tags);
        } else {
            $paginator = $contactTagRepository->findTags(
                $request->get('q', ''),
                $request->get('offset', 0),
                $request->get('count', 100)
            );

            $tags = $paginator->getQuery()->getResult();
            $count_result = $paginator->count();
        }

        $tagsNormalized = $normalizer->normalize($tags, 'json', [
            AbstractNormalizer::ATTRIBUTES => [
                'id',
                'name',
                'color',
            ], ]);

        if (count($tagsNormalized) > 0) {
            array_unshift($tagsNormalized, [
                'id' => 0,
                'name' => 'Без тега',
                'color' => 'black',
            ]);
        }

        return $this->json([
            'meta' => [
                'count' => $count_result,
            ],
            'data' => $tagsNormalized,
        ]);
    }

    /**
     * @param EntityManagerInterface $manager
     * @param PropertyValidator      $propertyValidator
     * @param ContactTagRepository   $contactTagRepository
     *
     * @throws UnprocessableEntity|BadRequestException
     */
    #[Route(path: '/tags', methods: ['POST'])]
    public function createTag(
        Request $request,
        CommandBus $commandBus
    ): Response {
        return $this->json($commandBus
            ->get('ContactCreateTag')
            ->setup(new Input($request->request->all()))
            ->validate()
            ->handle(), Response::HTTP_CREATED);
    }

    /**
     * Массовая установка тегов для контактов.
     */
    #[Route(path: '/tags/set', methods: ['POST'])]
    public function setTags(CommandBus $commandBus, Request $request): Response
    {
        $commandBus
            ->get('ContactAssignTags')
            ->setup(new Input($request->request->all()))
            ->validate()
            ->handle();

        return new Response('', Response::HTTP_ACCEPTED);
    }
}
