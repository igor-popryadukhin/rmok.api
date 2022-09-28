<?php

namespace App\Controller;

use App\Component\CommandBus\CommandBus;
use App\Component\CommandBus\Input\Input;
use App\Domain\Autodialer;
use App\Entity;
use App\Repository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
#[Route(path: '/auto-dialers')]
class AutodialerController extends BaseController
{
    /**
     * @param \App\Domain\Autodialer\Find\Validator          $validator
     * @param \App\Domain\Autodialer\Find\FindItems          $findItems
     * @param \App\Domain\Autodialer\Find\FindItemsNormalize $findItemsNormalize
     *
     * @throws \App\Exception\Http\BadRequestException
     */
    #[Route(methods: ['GET'])]
    public function getAutodialer(
        Request $request,
        Autodialer\Find\Validator $validator,
        Autodialer\Find\FindItems $findItems,
        Autodialer\Find\FindItemsNormalize $findItemsNormalize
    ): Response {
        $violations = $validator->validateRequest($request);

        if (count($violations) > 0) {
            $this->createBadRequestException($violations);
        }

        $paginator = $findItems->find($request);

        return $this->json([
            'meta' => [
                'count' => $paginator->count(),
            ],
            'data' => $findItemsNormalize->normalize($paginator->getQuery()->getArrayResult()),
        ]);
    }

    #[Route(path: '/{id}', methods: ['GET'])]
    public function getAutodialerById(
        int $id,
        CommandBus $commandBus
    ): Response {
        return $this->json($commandBus
            ->get('AutodialerGetById')
            ->setup(new Input([
                'id' => $id,
            ]))
            ->validate()
            ->handle()
            ->getData());
    }

    #[Route(path: '/{id}/summary', methods: ['GET'])]
    public function getAutodialerSummary(
        int $id,
        CommandBus $commandBus
    ): Response {
        return $this->json($commandBus
            ->get('AutodialerGetSummary')
            ->setup(new Input([
                'id' => $id,
            ]))
            ->validate()
            ->handle()
            ->getData());
    }

    #[Route(path: '/{id}/calls', methods: ['GET'])]
    public function getCalls(
        int $id,
        Request $request,
        CommandBus $commandBus
    ): Response {
        $input = new Input($request->query->all());
        $input->setParameter('id', $id);

        return $this->json($commandBus
            ->get('AutodialerGetCalls')
            ->setup($input)
            ->validate()
            ->handle()
            ->getData());
    }

    #[Route(path: '/{id}/calls/{call_id}', methods: ['GET'])]
    public function getCallById(
        int $id,
        int $call_id,
        Request $request,
        CommandBus $commandBus
    ): Response {
        return $this->json($commandBus
            ->get('AutodialerGetCallById')
            ->setup(new Input([
                'id' => $call_id,
            ]))
            ->validate()
            ->handle()
            ->getData());
    }

    #[Route(path: '/{id}/journal', methods: ['GET'])]
    public function getJournal(
        int $id,
        Request $request,
        CommandBus $commandBus
    ): Response {
        $input = new Input();
        $input->setParameters($request->query->all());
        $input->setParameter('id', $id);

        return $this->json($commandBus
            ->get('AutodialerGetJournal')
            ->setup($input)
            ->validate()
            ->handle()
            ->getData());
    }

    #[Route(path: '/{id}/stats/online', methods: ['GET'])]
    public function getStatsOnline(
        int $id,
        Request $request,
        CommandBus $commandBus
    ): Response {
        return $this->json($commandBus
            ->get('AutodialerGetStatisticOnline')
            ->setup(new Input([
                'id' => $id,
                ...$request->query->all(),
            ]))
            ->validate()
            ->handle()
            ->getData());
    }

    #[Route(path: '/{id}/{state}', requirements: ['id' => '\d+', 'state' => 'start|stop'], methods: ['GET'])]
    public function startOrStop(
        int $id,
        string $state,
        CommandBus $commandBus
    ): Response {
        $input = new Input([
            'id' => $id,
        ]);

        switch ($state) {
            case 'start':
                $commandBus
                    ->get('AutodialerStart')
                    ->setup($input)
                    ->validate()
                    ->handle();
                break;

            case 'stop':
                $commandBus
                    ->get('AutodialerStop')
                    ->setup($input)
                    ->validate()
                    ->handle();
                break;
        }

        return new Response();
    }

    /**
     * Создаёт новый "автодозвон".
     *
     * @param \App\Repository\ProjectRepository       $projectRepository
     * @param \App\Domain\Autodialer\Create\Validator $autodialerValidator
     * @param \App\Domain\Autodialer\Create\Factory   $autodialerFactory
     *
     * @throws \App\Exception\Http\BadRequestException
     * @throws \App\Exception\Http\UnprocessableEntity
     */
    #[Route(methods: ['POST'])]
    public function autodialerCreate(
        Request $request,
        Repository\ProjectRepository $projectRepository,
        Autodialer\Create\Validator $autodialerValidator,
        Autodialer\Create\Factory $autodialerFactory
    ): JsonResponse {
        $violations = $autodialerValidator->validateRequest($request);

        if (count($violations) > 0) {
            $this->createBadRequestException($violations);
        }

        $project = $projectRepository->find($request->get('project_id'));

        if (!$project instanceof Entity\Project) {
            $this->createUnprocessableEntityException('Невозможно создать автодозвон, проект не доступен.');
        }

        $autodialer = $autodialerFactory->create($request, $project);

        $this->getEntityManager()->persist($autodialer);
        $this->getEntityManager()->flush();

        return $this->json([
            'id' => $autodialer->getId(),
        ], 201);
    }

    /**
     * Редактирует параметры автодозвона.
     *
     * @param \App\Repository\AutodialerRepository    $autodialerRepository
     * @param \App\Domain\Autodialer\Update\Validator $validator
     * @param \App\Domain\Autodialer\Update\Update    $update
     *
     * @throws \App\Exception\Http\BadRequestException
     */
    #[Route(path: '/{id}', methods: ['PATCH'])]
    public function update(
        int $id,
        Request $request,
        Repository\AutodialerRepository $autodialerRepository,
        Autodialer\Update\Validator $validator,
        Autodialer\Update\Update $update
    ): Response {
        $violations = $validator->validateRequest($request);

        if (count($violations) > 0) {
            $this->createBadRequestException($violations);
        }

        $autodialer = $autodialerRepository->find($id);

        $update->update($request, $autodialer);

        $this->getEntityManager()->flush();

        return new Response('');
    }

    /**
     * Возвращает системные статусы автодозвона.
     */
    #[Route(path: '/system-statuses', methods: ['GET'])]
    public function getSystemStatuses(
        CommandBus $commandBus
    ): Response {
        return $this->json($commandBus
            ->get('AutodialerGetSystemStatuses')
            ->validate()
            ->handle()->getData());
    }

    #[Route(path: '/{autodialer_id}/add-contacts', methods: ['POST'])]
    public function addContacts(
        int $autodialer_id,
        Request $request,
        CommandBus $commandBus
    ): Response {
        $input = new Input();
        $input->setParameters($request->request->all());
        $input->setParameter('autodialer_id', $autodialer_id);

        $commandBus
            ->get('AutodialerAddContacts')
            ->setup($input)
            ->validate()
            ->handle();

        return new Response('', Response::HTTP_ACCEPTED);
    }

    #[Route(path: '/{autodialer_id}/contacts', methods: ['DELETE'])]
    public function deleteContacts(
        int $autodialer_id,
        Request $request,
        CommandBus $commandBus
    ): Response {
        $input = new Input();
        $input->setParameters($request->query->all());
        $input->setParameter('autodialer_id', $autodialer_id);

        $commandBus
            ->get('AutodialerDeleteContacts')
            ->setup($input)
            ->validate()
            ->handle();

        return new Response('', Response::HTTP_OK);
    }

    #[Route(path: '/{id}/operators', methods: ['GET'])]
    public function getOperators(
        int $id,
        Request $request,
        CommandBus $commandBus
    ): Response {
        $input = new Input();
        $input->setParameters($request->request->all());
        $input->setParameter('autodialer_id', $id);
        $input->setParameter('offset', $request->get('offset', 0));
        $input->setParameter('count', $request->get('count', 30));

        return $this->json($commandBus
            ->get('AutodialerGetOperators')
            ->setup($input)
            ->validate()
            ->handle()
            ->getData());
    }

    /**
     * Добавляет операторов в список автодозвона.
     */
    #[Route(path: '/{id}/operators', methods: ['POST'])]
    public function addOperators(
        int $id,
        Request $request,
        CommandBus $commandBus
    ): Response {
        $input = new Input();
        $input->setParameters($request->request->all());
        $input->setParameter('autodialer_id', $id);

        $commandBus
            ->get('AutodialerAddOperators')
            ->setup($input)
            ->validate()
            ->handle();

        return new Response('', Response::HTTP_NO_CONTENT);
    }

    /**
     * Исключает (не удаляет) оператора из списка автодозвона.
     */
    #[Route(path: '/{id}/operators/exclude', methods: ['GET', 'POST'])]
    public function excludeOperators(
        int $id,
        Request $request,
        CommandBus $commandBus
    ): Response {
        $input = new Input();
        $input->setParameters(array_merge($request->request->all(), $request->query->all()));
        $input->setParameter('autodialer_id', $id);

        $commandBus
            ->get('AutodialerExcludeOperators')
            ->setup($input)
            ->validate()
            ->handle();

        return new Response('', Response::HTTP_NO_CONTENT);
    }
}
