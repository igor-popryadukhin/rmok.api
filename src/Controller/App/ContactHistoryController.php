<?php

namespace Src\Controller\App;

use Aws\Exception\AwsException;
use Aws\Sdk;
use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use GuzzleHttp\Psr7\Stream;
use Src\Classes\AbstractController;
use Src\DBAL\ContactCallOriginatorType;
use Src\DBAL\ContactHistoryType;
use Src\DBAL\LogActionType;
use Src\Entity\Contact;
use Src\Entity\ContactHistory;
use Src\Entity\Project;
use Src\Entity\Status;
use Src\Exception\Http\BadRequestException;
use Src\Exception\Http\ConflictException;
use Src\Exception\Http\NotFoundException;
use Src\Repository\ContactHistoryRepository;
use Src\Repository\ContactRepository;
use Src\Repository\StatusRepository;
use Src\Service\FileCache;
use Src\Validator\PropertyValidator\Constraints\HistoryScheme;
use Src\Validator\PropertyValidator\PropertyValidator;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Class ContactController
 *
 * @package Src\Controller\App
 */
class ContactHistoryController extends AbstractController
{
    /**
     * @Route(
     *     path="/contacts/{contact_id}/history",
     *     requirements={"contact_id": "\d+"},
     *     methods={"GET"}
     * )
     * @param int                      $contact_id
     * @param Request                  $request
     * @param ContactHistoryRepository $contactHistoryRepository
     * @param NormalizerInterface      $normalizer
     *
     * @return JsonResponse
     * @throws ExceptionInterface
     */
    public function getHistory(int $contact_id, Request $request, ContactHistoryRepository $contactHistoryRepository, NormalizerInterface $normalizer): JsonResponse
    {
        $criteria["contact"] = $contact_id;

        // TODO: УБРАТЬ, ДАТЬ ВОЗМОЖНОСТЬ ОПЕРАТОРУ ВИДЕТЬ ИСТОРИЮ
//        if ($this->getUser()->getRole()->getUse() === RoleUseType::FOR_CALLS) {
//            // Контакты только текущего оператора
//            $criteria["owner"] = $this->getUser()->getId();
//
//            if ($this->getUser()->getProject() instanceof Project) {
//                $criteria["project"] = $this->getUser()->getProject()->getId();
//            }
//        }

        $orderBy["id"] = "DESC";

        $contactHistories = $contactHistoryRepository->findBy(
            $criteria,
            $orderBy,
            $request->get("count", 100),
            $request->get("offset", 0)
        );

        $contactHistoriesNormalized = $normalizer->normalize($contactHistories, null, [
            "status", "transform", "contact"
        ]);

        return $this->json([
            "meta" => [
                "type" => "array",
                "count" => $contactHistoryRepository->count($criteria)
            ],
            "data" => $contactHistoriesNormalized
        ]);
    }


    /**
     * @Route(
     *     path="/contacts/history/{history_id}",
     *     requirements={"history_id": "\d+"},
     *     methods={"GET"}
     * )
     * @param int                      $history_id
     * @param Request                  $request
     * @param ContactHistoryRepository $contactHistoryRepository
     * @param NormalizerInterface      $normalizer
     * @param TranslatorInterface      $translator
     *
     * @return JsonResponse
     * @throws ExceptionInterface
     * @throws NotFoundException
     */
    public function getHistoryById(int $history_id, Request $request, ContactHistoryRepository $contactHistoryRepository, NormalizerInterface $normalizer, TranslatorInterface $translator): JsonResponse
    {
        $contactHistory = $contactHistoryRepository->find($history_id);

        if (!$contactHistory instanceof ContactHistory) {
            throw new NotFoundException($translator->trans("Contact history not found.", [], null, $request->getLocale()));
        }

        $contactHistoryNormalized = $normalizer->normalize($contactHistory, null, [
            "status", "transform"
        ]);

        $this->logInfo(LogActionType::CONTACTHISTORY_GETHISTORYBYID);

        return $this->json($contactHistoryNormalized);
    }


    /**
     * Создаёт историю звонка для контакта.
     *
     * @Route(
     *     path="/contacts/{contact_id}/history",
     *     requirements={"contact_id": "\d+"},
     *     methods={"POST"}
     * )
     * @param int                    $contact_id
     * @param Request                $request
     * @param ContactRepository      $contactRepository
     * @param EntityManagerInterface $manager
     * @param TranslatorInterface    $translator
     * @param PropertyValidator      $propertyValidator
     *
     * @return Response
     * @throws BadRequestException
     * @throws ConflictException
     * @throws NotFoundException
     */
    public function createHistory(
        int $contact_id,
        Request $request,
        ContactRepository $contactRepository,
        EntityManagerInterface $manager,
        TranslatorInterface $translator,
        PropertyValidator $propertyValidator
    ): Response
    {
        // Проверяю входящие данные
        $propertyValidator->validate($request->request->all(), HistoryScheme::class);

        $contact = $contactRepository->find($contact_id);

        if (!$contact instanceof Contact) {
            throw new NotFoundException("Contact not found");
        }

        /*
         * Если контакт вне проекта, не разрешать выполнение запроса, конфликт интересов.
         * Такого в принципе не произойдёт, но мало ли.
         * Потому что, далее это проект будет записан в историю.
         */
        if (!$contact->getProject() instanceof Project) {
            throw new ConflictException("Project unavailable", "project_unavailable");
        }

        $contact->setUsed(true); // Помечаю, факт использования
        $contact->setLastCallAt(new DateTime()); // Устанавливаю дату и время последнего звонка

        $contactHistory = new ContactHistory();

        // Session time
        if ($request->get("type") == ContactHistoryType::CALL) {
            if (!$request->request->has("session_start_time") or !$request->request->has("session_end_time")) {
                throw new BadRequestException($translator->trans("Falsch formulierte Anfrage", [], null, $request->getLocale()));
            }
            $sessionStartTime = new DateTime();
            $sessionStartTime->setTimestamp($request->get("session_start_time"));

            $sessionEndTime = new DateTime();
            $sessionEndTime->setTimestamp($request->get("session_end_time"));

            $contactHistory->setSessionStartTime($sessionStartTime);
            $contactHistory->setSessionEndTime($sessionEndTime);
        }

        $callStartTime = null;
        $callEndTime = null;

        if ($request->request->has("start_timestamp") and $request->request->has("end_timestamp")) {
            // Объект Date, указывающий время начала сеанса звонка.
            $callStartTime = new DateTime();
            $callStartTime->setTimestamp($request->get("start_timestamp", $callStartTime->getTimestamp()));

            // Объект Date, указывающий время окончания сеанса звонка.
            $callEndTime = new DateTime();
            $callEndTime->setTimestamp($request->get("end_timestamp", $callEndTime->getTimestamp()));
        }

        $contactHistory->setContact($contact);
        $contactHistory->setCallStartTime($callStartTime);
        $contactHistory->setCallEndTime($callEndTime);
        $contactHistory->setType($request->get("type"));
        $contactHistory->setOriginator($request->get("originator", ContactCallOriginatorType::UNDEFINED));
        $contactHistory->setCause($request->get("cause", 0));
        $contactHistory->setDirection($request->get("direction"));
        $contactHistory->setTarget($request->get("target"));
        $contactHistory->setComment($request->get("comment"));
        $contactHistory->setOwner($this->getUser()); // Владелец записи.
        $contactHistory->setCreator($this->getUser()); // Создатель записи.
        $contactHistory->setUserGroup($this->getUser()->getGroup());
        $contactHistory->setAudioRecordingId($request->get("audio_record_id"));
        $contactHistory->setOrganization($contact->getOrganization());
        $contactHistory->setProject($contact->getProject()); // Устанавливаю проект контакта

        $manager->persist($contactHistory);
        $manager->flush();

        $this->logInfo(LogActionType::CONTACTHISTORY_POSTHISTORY);

        return $this->json([
            "id" => $contactHistory->getId()
        ], Response::HTTP_CREATED);
    }


    /**
     * @Route(
     *     path="/contacts/history/{history_id}",
     *     requirements={"history_id": "\d+"},
     *     methods={"PATCH"}
     * )
     * @param int                      $history_id
     * @param Request                  $request
     * @param ContactHistoryRepository $contactHistoryRepository
     * @param StatusRepository         $statusRepository
     * @param EntityManagerInterface   $manager
     * @param TranslatorInterface      $translator
     *
     * @return Response
     * @throws NotFoundException
     */
    public function patchHistory(
        int $history_id,
        Request $request,
        ContactHistoryRepository $contactHistoryRepository,
        StatusRepository $statusRepository,
        EntityManagerInterface $manager,
        TranslatorInterface $translator
    ): Response
    {
        $contactHistory = $contactHistoryRepository->find($history_id);

        if (!$contactHistory instanceof ContactHistory) {
            throw new NotFoundException($translator->trans("Contact history not found.", [], null, $request->getLocale()));
        }

        if ($request->request->has("status_id")) {
            $status = $statusRepository->find($request->get("status_id", 0));
            if ($status instanceof Status) {
                $contactHistory->setStatus($status);
                $contactHistory->setStatusResult($status->getName());
                $contactHistory->setStatusColor($status->getGroup()->getColor());
            }
        }

        $contactHistory->setComment($request->get("comment", $contactHistory->getComment()));
        $contactHistory->getContact()->setLastCallAt(new DateTime()); // Устанавливаю дату и время последнего звонка

        $manager->flush();

        $this->logInfo(LogActionType::CONTACTHISTORY_PATCHHISTORY);

        return $this->json("", Response::HTTP_NO_CONTENT);
    }


    /**
     * @Route(
     *     path="/contacts/history/{history_id}/audio",
     *     requirements={"history_id": "\d+"},
     *     methods={"GET"}
     * )
     * @param int                      $history_id
     * @param Request                  $request
     * @param ContactHistoryRepository $contactHistoryRepository
     * @param TranslatorInterface      $translator
     * @param FileCache                $fileCache
     *
     * @return JsonResponse
     * @throws NotFoundException
     */
    public function getAudioRecord(
        int $history_id,
        Request $request,
        ContactHistoryRepository $contactHistoryRepository,
        TranslatorInterface $translator,
        FileCache $fileCache,
        HttpClientInterface $client
    ): JsonResponse
    {
        $contactHistory = $contactHistoryRepository->find($history_id);

        if (!$contactHistory instanceof ContactHistory) {
            throw new NotFoundException($translator->trans("Contact history not found.", [], null, $request->getLocale()));
        }

        $audio_record_id = $contactHistory->getAudioRecordingId();
        $fileName = $contactHistory->getAudioRecordingId() . ".mp3";

        if ($fileCache->isStored($fileName)) {
            $url = $fileCache->resolve($fileName);
        } else {
            // TODO: КОСТЫЛЬ ПО ПРОСЬБЕ ЯНУШКОВСКОГО АЛЕКСАНДРА.
            $response = $client->request(
                "GET",
                "https://api.prod.rk-env.ru/callrecording/v1/bycallid/$audio_record_id?api_key=3f8ddc70-d01e-11eb-ba60-19cc747a7e82",
                [
                    "max_redirects" => 1
                ]
            );

            if ( $response->getStatusCode() === 200) {
                $fileCache->store($fileName, $response->getContent(false));
                $url = $fileCache->resolve($fileName);

                return $this->json([
                    "url" => $url
                ]);
            }

            // Если файла в кеше нет, достаём его из S3
            // В конкретном случае, это временное решение
            // Логику можно вынести в отдельный сервис, мало ли где ещё понадобится доступ к внешнему хранилищу
            $sdk = new Sdk([
                "credentials" => [
                    "key" => $_ENV["AWS_ACCESS_KEY_ID"],
                    "secret" => $_ENV["AWS_SECRET_ACCESS_KEY"],
                ],
                "region" => "us-east-1",
                "endpoint" => "https://storage.yandexcloud.net",
                "version" => "latest",
            ]);
            $s3Client = $sdk->createS3();

            try {
                $result = $s3Client->getObject([
                    "Bucket" => "crm-callrecords",
                    "Key" => $contactHistory->getAudioRecordingId() . ".mp3",
                ]);

            } catch (Exception | AwsException $exception) {

                if ($exception instanceof AwsException) {
                    $message = $translator->trans("Audio file not found in cloud, cause: cause_param", [
                        "cause_param" => $exception->getAwsErrorMessage()
                    ], null, $request->getLocale());
                } else {
                    $message = $translator->trans("Audio file not found in cloud, cause: cause_param", [
                        "cause_param" => $exception->getMessage()
                    ], null, $request->getLocale());
                }

                throw new NotFoundException($message, "audio_not_found");
            }

            /** @var Stream $stream */
            $stream = $result["Body"];

            $fileCache->store($fileName, $stream->getContents());
            $url = $fileCache->resolve($fileName);
        }

        $this->logInfo(LogActionType::CONTACTHISTORY_GETAUDIORECORD);

        return $this->json([
            "url" => $url
        ]);
    }


    /**
     * Отдача статического файла звукозаписи
     * Что бы не зависеть от конфигурации сервера отдаём файл средствами Symfony
     *
     * @Route(
     *     path="/contacts/history/audio/{file_name}",
     *     requirements={"file_name": "([a-z0-9\-]+)\.(mp3)"},
     *     methods={"GET"}
     * )
     * @param string    $file_name
     * @param FileCache $fileCache
     *
     * @return BinaryFileResponse
     * @throws NotFoundException
     */
    public function getAudioFile(
        string $file_name,
        FileCache $fileCache
    ): BinaryFileResponse
    {
        if ($fileCache->isStored($file_name)) {

            $this->logInfo(LogActionType::CONTACTHISTORY_GETAUDIOFILE);

            return new BinaryFileResponse($fileCache->getFile($file_name), Response::HTTP_OK, [
                "Content-Disposition" => "attachment; filename=\"$file_name\""
            ]);
        } else {
            throw new NotFoundException("Audio file not found in cache ", "audio_not_found");
        }
    }
}
