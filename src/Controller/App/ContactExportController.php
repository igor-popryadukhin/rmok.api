<?php

namespace App\Controller\App;


use App\Classes\AbstractController;
use App\Component\CommandBus\CommandBus;
use App\Component\CommandBus\Input\Input;
use App\Exception\Http\NotFoundException;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Class ContactExportController
 *
 * @package App\Controller\App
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
     *     path="/download/{file_name}",
     *     methods={"GET"}
     * )
     * @param string                                        $file_name
     * @param \Symfony\Component\HttpKernel\KernelInterface $kernel
     *
     * @return BinaryFileResponse
     * @throws \App\Exception\Http\NotFoundException
     */
    public function getContactFile(
        string          $file_name,
        KernelInterface $kernel
    ): BinaryFileResponse
    {
        $pFileName = sprintf(
            "%s/data/exports/contacts/%s/%s",
            $kernel->getProjectDir(), $this->getUser()->getId(),
            $file_name
        );

        $filesystem = new Filesystem();
        if (!$filesystem->exists($pFileName)) {
            throw new NotFoundException("File not found");
        }

        $binaryResponse = new BinaryFileResponse($pFileName, Response::HTTP_OK);
        $binaryResponse->setPublic();
        $binaryResponse->setMaxAge(3600);
        $binaryResponse->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $file_name);

        return $binaryResponse;
    }
}
