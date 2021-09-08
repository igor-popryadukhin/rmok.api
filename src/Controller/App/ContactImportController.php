<?php

namespace Src\Controller\App;

use PhpOffice\PhpSpreadsheet\Reader\Exception;
use Src\Classes\AbstractController;
use Src\Exception\Http\MimeTypeException;
use Src\Message\ImportContact;
use Src\Message\SetTimeZoneContact;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Class ContactImportController
 *
 * @package Src\Controller\App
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
     * @param Request             $request
     * @param ValidatorInterface  $validator
     * @param MessageBusInterface $messageBus
     *
     * @return JsonResponse
     * @throws MimeTypeException
     */
    public function importContacts(
        Request $request,
        ValidatorInterface $validator,
        MessageBusInterface $messageBus
    ): Response
    {

        $uploadedFile = $request->files->get("files");

        // Проверяем файл на тип MIME
        $fileValidator = $validator->validate(
            $uploadedFile,
            new File([
                'maxSize' => ini_get('upload_max_filesize'),
                'mimeTypes' => [
                    'application/vnd.ms-excel',
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'text/csv'
                ]
            ])
        );

        if ($fileValidator->count() > 0) {
            $violation = $fileValidator[0];
            throw new MimeTypeException($violation->getMessage());
        }

        $originalFilename = pathinfo($uploadedFile->getClientOriginalName(), PATHINFO_FILENAME);
        $fileName = $originalFilename.'-'.uniqid().'.'.$uploadedFile->guessExtension();
        $pathUpload = $this->getParameter("app.cache_dir") . '/contacts_import';

        try {
            $uploadedFile->move($pathUpload, $fileName);
        } catch (FileException $e) {
            throw new FileException($e->getMessage());
        }

        try {
            $message = new ImportContact(
                $pathUpload .'/'. $fileName,
                $this->getUser()
            );

            $messageBus->dispatch($message);

            // Установка таймзоны
            $messageBus->dispatch(new SetTimeZoneContact());

        } catch (Exception $e) {
            throw new MimeTypeException($e->getMessage());
        }


        return new Response("", Response::HTTP_ACCEPTED);
    }
}
