<?php

namespace App\Controller;

use App\Classes\AbstractController;
use App\Component\CommandBus\CommandBus;
use App\Component\CommandBus\Input\Input;
use App\Entity;
use App\Exception\Http;
use App\Exception\Http\NotFoundException;
use App\Repository\ProjectRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/users')]
class UserController extends AbstractController
{
    #[Route(
        methods: ['GET']
    )]
    public function getUsers(
        Request $request,
        CommandBus $commandBus
    ): JsonResponse {
        $input = new Input($request->query->all());

        return $this->json($commandBus->get('UserGet')
            ->setup($input)
            ->validate()
            ->handle()
            ->getData());
    }

    /**
     * Создать нового пользователя.
     */
    #[Route(methods: ['POST'])]
    public function userCreate(
        Request $request,
        CommandBus $commandBus
    ): Response {
        $input = new Input($request->request->all());

        $data = $commandBus
            ->get('UserCreate')
            ->setup($input)
            ->validate()
            ->handle()
            ->getData();

        return $this->json($data, 201);
    }

    #[Route(
        path: '/create-validations',
        methods: ['POST']
    )]
    public function createValidations(
        Request $request,
        CommandBus $commandBus
    ): Response {
        $input = new Input($request->request->all());
        $data = $commandBus
            ->get('UserCreateValidation')
            ->setup($input)
            ->handle()
            ->getData();

        return $this->json($data);
    }

    #[Route(
        path: '/{id}',
        methods: ['PATCH']
    )]
    public function edit(
        string $id,
        Request $request,
        CommandBus $commandBus
    ): Response {
        $input = new Input($request->request->all());
        $input->setParameter('user_id', $id);

        $commandBus
            ->get('UserEdit')
            ->setup($input)
            ->handle();

        return new Response();
    }

    #[Route(
        path: '/{id}',
        methods: ['GET']
    )]
    public function getById(
        string $id,
        CommandBus $commandBus
    ): JsonResponse {
        $input = new Input();
        $input->setParameter('id', $id);
        $data = $commandBus
            ->get('UserGetById')
            ->setup($input)
            ->handle()
            ->getData();

        return $this->json($data);
    }

    /**
     * Установить проект пользователю.
     *
     * @throws NotFoundException
     */
    #[Route(
        path: '/{user_id}/projects/{project_id}',
        methods: ['GET', 'PATCH']
    )]
    public function setProject(
        string $user_id,
        string $project_id,
        Request $request,
        UserRepository $userRepository,
        ProjectRepository $projectRepository,
        EntityManagerInterface $manager,
        TranslatorInterface $translator
    ): Response {
        $project = $projectRepository->find($project_id);

        if (!$project instanceof Entity\Project) {
            throw new Http\NotFoundException('The project was not found.');
        }

        $user = $userRepository->find($user_id);

        if (!$user instanceof Entity\User) {
            throw new Http\NotFoundException($translator->trans('User not found.', [], null, $request->getLocale()), 'user_not_found');
        }

        $user->setProject($project);

        $manager->flush();

        $this->logInfo(LogActionType::USER_SETPROJECT, [
            'id' => $user_id,
            'project_id' => $project_id,
        ]);

        return new Response('', Response::HTTP_NO_CONTENT);
    }

    /**
     * Установить проект пользователю.
     *
     * @throws ExceptionInterface
     * @throws NotFoundException
     */
    #[Route(
        path: '/{user_id}/pbx-configuration',
        methods: ['GET', 'PUT', 'DELETE']
    )]
    public function pbxConfig(
        string $user_id,
        Request $request,
        CommandBus $commandBus,
        NormalizerInterface $normalizer
    ): Response {
        $input = new Input($request->request->all());
        $input->setParameter('user_id', $user_id);

        if ('PUT' === $request->getMethod()) {
            $commandBus
                ->get('UserPBXConfigSave')
                ->setup($input)
                ->handle();
        } elseif ('GET' === $request->getMethod()) {
            $data = $commandBus
                ->get('UserPBXConfigGet')
                ->setup($input)
                ->handle()
                ->getData();

            return $this->json($normalizer->normalize($data));
        } elseif ('DELETE' === $request->getMethod()) {
            $commandBus
                ->get('UserPBXConfigDelete')
                ->setup(new Input(['user_id' => $user_id]))
                ->handle();

            return new Response();
        }
        throw new Http\NotFoundException('HTTP Not Found');
    }

    /**
     * @throws ExceptionInterface
     */
    #[Route(path: '/login_verification', methods: ['GET'])]
    public function loginVerification(
        Request $request,
        CommandBus $commandBus,
        NormalizerInterface $normalizer
    ): JsonResponse {
        $data = $commandBus
            ->get('UserLoginVerification')
            ->setup(new Input([
                'q' => $request->get('q', ''),
            ]))
            ->handle()
            ->getData();

        return $this->json([
            'data' => $normalizer->normalize($data),
        ]);
    }

    /**
     * Возвращает список последних активных сессий.
     *
     * @throws ExceptionInterface
     */
    #[Route(path: '/{user_id}/sessions', methods: ['GET'])]
    public function getSessions(
        string $user_id,
        Request $request,
        CommandBus $commandBus,
        NormalizerInterface $normalizer
    ): JsonResponse {
        $input = new Input($request->query->all());
        $input->setParameter('user_id', $user_id);

        /** @var Paginator $paginator */
        $paginator = $commandBus
            ->get('UserGetSessions')
            ->setup($input)
            ->validate()
            ->handle()
            ->getData();

        return $this->json([
            'meta' => [
                'count' => $paginator->count(),
            ],
            'data' => $normalizer->normalize($paginator->getQuery()->getResult()),
        ]);
    }
}
