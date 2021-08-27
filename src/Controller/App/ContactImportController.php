<?php

namespace Src\Controller\App;


use Doctrine\ORM\EntityManagerInterface;
use libphonenumber\PhoneNumberFormat;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Exception;
use Psr\Log\LoggerInterface;
use Src\Classes\AbstractController;
use Src\Classes\FIOAnalyzerHelper;
use Src\Component\CommandBus\CommandBus;
use Src\DBAL\LogActionType;
use Src\Entity\Contact;
use Src\Entity\ContactPhone;
use Src\Exception\Http\MimeTypeException;
use Src\Message\ImportContact;
use Src\Service\LibPhoneNumber;
use Src\Validator\PropertyValidator\PropertyValidator;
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

        $uploadedFile = $request->files->get('files');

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

        try {
            $message = new ImportContact(
                $uploadedFile,
                $this->getUser()
            );

            $messageBus->dispatch($message);
        } catch (Exception $e) {
            throw new MimeTypeException($e->getMessage());
        }


        return new Response("", Response::HTTP_ACCEPTED);
    }
}
