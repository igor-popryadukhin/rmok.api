<?php

namespace Src\Controller\App;


use Src\Classes\AbstractController;
use Src\Component\CommandBus\CommandBus;
use Src\Component\CommandBus\Input\Input;
use Src\Exception\Http\NotFoundException;
use Src\Service\FileCache;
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
     * @throws NotFoundException
     */
    public function getContactFile(
        string $file_name
    ): BinaryFileResponse
    {
        $fileCache = new fileCache(
            [
                "root" => $this->getParameter("app.cache_dir") . '/contacts_export',
                "domain" => $this->getParameter("app.contact_file_domain")
            ]);

        if ($fileCache->isStored($file_name)) {
            return new BinaryFileResponse($fileCache->getFile($file_name), Response::HTTP_OK, [
                "Content-Disposition" => "attachment; filename=\"$file_name\""
            ]);
        } else {
            throw new NotFoundException("Contact file not found in cache ", "contact_file_not_found");
        }
    }
}
