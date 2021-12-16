<?php

namespace App\Controller\App;

use App\Classes\AbstractController;
use App\Component\CommandBus\CommandBus;
use App\Component\CommandBus\Input\Input;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Class ContactImportController
 *
 * @package App\Controller\App
 * @Route("/contacts/import")
 */
class ContactImportController extends AbstractController
{

    /**
     *
     * @Route(
     *     methods={"POST"}
     * )
     *
     * @param Request                              $request
     * @param \App\Component\CommandBus\CommandBus $commandBus
     *
     * @return JsonResponse
     */
    public function importContacts(
        Request    $request,
        CommandBus $commandBus
    ): Response
    {
        $commandBus
            ->get("ContactImport")
            ->setup(new Input([
                "file" => $request->files->get("file")
            ]))
            ->validate()
            ->handle();

        return new Response("", Response::HTTP_ACCEPTED);
    }
}
