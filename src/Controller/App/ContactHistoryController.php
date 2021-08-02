<?php

namespace Src\Controller\App;

use Aws\Exception\AwsException;
use Aws\Sdk;
use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use GuzzleHttp\Psr7\Stream;
use Src\Classes\AbstractController;
use Src\Component\CommandBus\CommandBus;
use Src\Component\CommandBus\Input\Input;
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
     * @param int        $contact_id
     * @param Request    $request
     * @param CommandBus $commandBus
     *
     * @return Response
     * @throws BadRequestException
     */
    public function createHistory(
        int        $contact_id,
        Request    $request,
        CommandBus $commandBus
    ): Response
    {
        return $commandBus
            ->get("ContactHistoryCreate")
            ->handle(new Input(array_merge($request->request->all(), [
                "contact_id" => $contact_id
            ])));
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
