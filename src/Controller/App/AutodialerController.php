<?php

namespace Src\Controller\App;

use Src\Classes\AbstractController;
use Src\Component\CommandBus\CommandBus;
use Src\Component\CommandBus\Input\Input;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * @Route("/autodialer")
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerController extends AbstractController
{
    /**
     * @Route(
     *     path="/params",
     *     methods={"GET"}
     * )
     * @param \Src\Component\CommandBus\CommandBus      $commandBus
     * @param \Symfony\Component\HttpFoundation\Request $request
     *
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function getAutodialer(CommandBus $commandBus, Request $request): Response
    {
        return $this->json($commandBus
            ->get("AutodialerGetList")
            ->setup(new Input($request->query->all()))
            ->validate()
            ->handle()
            ->getData());
    }


}
