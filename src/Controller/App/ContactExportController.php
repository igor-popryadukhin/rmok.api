<?php

namespace Src\Controller\App;


use Src\Classes\AbstractController;
use Src\Component\CommandBus\CommandBus;
use Src\Component\CommandBus\Input\Input;
use Src\Exception\Http\NotFoundException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Class ContactExportController
 *
 * @package Src\Controller\App
 * @Route("/contacts/export")
 */
class ContactExportController extends AbstractController
{
    /**
     * @Route(
     *     methods={"POST"}
     * )
     * @param Request    $request
     * @param CommandBus $commandBus
     *
     * @return Response
     */
    public function exportContacts(
        Request $request,
        CommandBus $commandBus
    ): Response
    {
        $this->denyAccessUnlessGranted("IMPORT_EXPORT_CONTACTS");

        $commandBus
            ->get("ContactExport")
            ->setup(new Input($request->request->all()))
            ->validate()
            ->handle();

        return new Response("", Response::HTTP_ACCEPTED);
    }

    /**
     * Отдача статического файла с контактами
     * Что бы не зависеть от конфигурации сервера отдаём файл средствами Symfony
     *
     * @Route(
     *     path="/file/{file_name}",
     *     requirements={"file_name": "([a-zA-Z0-9_\-]+)\.(xlsx)"},
     *     methods={"GET"}
     * )
     * @param string $file_name
     *
     * @return BinaryFileResponse
     */
    public function getContactFile(
        string $file_name
    ): BinaryFileResponse
    {
        $file = $this->getParameter("app.project_dir") . "/public/contacts_export/$file_name";
        if (is_file($file)) {
            return new BinaryFileResponse($file, Response::HTTP_OK, [
                "Content-Disposition" => "attachment; filename=\"$file_name\""
            ]);
        } else {
            throw new NotFoundException("File not found");
        }

    }
}
