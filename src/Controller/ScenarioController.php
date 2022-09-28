<?php

namespace App\Controller;

use App\Classes\AbstractController;
use App\Component\CommandBus\CommandBus;
use App\Component\CommandBus\Input\Input;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route(path: '/scenarios')]
class ScenarioController extends AbstractController
{
    /**
     * Получаем все сценарий.
     */
    #[Route(methods: ['GET'])]
    public function getScenario(CommandBus $commandBus, Request $request): Response
    {
        return $this->json($commandBus
            ->get('ScenarioGetList')
            ->setup(new Input($request->query->all()))
            ->validate()
            ->handle()
            ->getData());
    }

    /**
     * Получаем один сценарий по ИД.
     */
    #[Route(path: '/{id}', methods: ['GET'])]
    public function getScenarioById(
        int $id,
        CommandBus $commandBus
    ): Response {
        return $this->json($commandBus
            ->get('ScenarioGetById')
            ->setup(new Input([
                'id' => $id,
            ]))
            ->validate()
            ->handle()
            ->getData());
    }

    /**
     * Создаём сценарий.
     */
    #[Route(methods: ['POST'])]
    public function scenarioCreate(
        Request $request,
        CommandBus $commandBus
    ): Response {
        return $this->json($commandBus
            ->get('ScenarioCreate')
            ->setup(new Input($request->request->all()))
            ->validate()
            ->handle()
            ->getData(), 201);
    }

    /**
     * Редактируем сценарий.
     */
    #[Route(path: '/{id}', methods: ['PATCH'])]
    public function scenarioEdit(
        int $id,
        Request $request,
        CommandBus $commandBus
    ): Response {
        $input = new Input();
        $input->setParameters($request->request->all());
        $input->setParameter('id', $id);

        $commandBus
            ->get('ScenarioEdit')
            ->setup($input)
            ->validate()
            ->handle();

        return new Response('');
    }

    /**
     * Удаление сценария.
     *
     * @throws \App\Exception\Http\BadRequestException
     */
    #[Route(path: '/{id}', methods: ['DELETE'])]
    public function scenarioDelete(int $id, CommandBus $commandBus): Response
    {
        $input = new Input();
        $input->setParameter('id', $id);

        $commandBus
            ->get('ScenarioDelete')
            ->setup($input)
            ->validate()
            ->handle();

        return new Response();
    }
}
