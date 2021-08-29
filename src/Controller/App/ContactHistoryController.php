<?php

namespace Src\Controller\App;

use Aws\Exception\AwsException;
use Aws\Sdk;
use Exception;
use GuzzleHttp\Psr7\Stream;
use Src\Classes\AbstractController;
use Src\Component\CommandBus\CommandBus;
use Src\Component\CommandBus\Input\Input;
use Src\DBAL\LogActionType;
use Src\Entity\Contact;
use Src\Entity\ContactHistory;
use Src\Exception\Http\NotFoundException;
use Src\Message\CloseAllTasks;
use Src\Message\SSENotification;
use Src\Repository\ContactHistoryRepository;
use Src\Repository\ContactRepository;
use Src\Service\FileCache;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Annotation\Route;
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
     * Вернёт историю одного контакта.
     *
     * @Route(
     *     path="/contacts/{contact_id}/history",
     *     requirements={"contact_id": "\d+"},
     *     methods={"GET"}
     * )
     * @param int                               $contact_id
     * @param Request                           $request
     * @param \Src\Repository\ContactRepository $contactRepository
     * @param NormalizerInterface               $normalizer
     *
     * @return JsonResponse
     * @throws \Src\Exception\Http\NotFoundException
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    public function getHistory(
        int $contact_id,
        Request $request,
        ContactRepository $contactRepository,
        NormalizerInterface $normalizer
    ): JsonResponse
    {

        $contact = $contactRepository->find($contact_id);

        if (!$contact instanceof Contact) {
            throw new NotFoundException("Contact not found");
        }

        $collection = $contact->getHistory(!$request->get("all", false));

        $contactHistoriesNormalized = $normalizer->normalize(
            $collection->slice(
                $request->get("offset", 0),
                $request->get("count", 50)
            ),
            null, [
            "status", "transform", "contact"
        ]);

        return $this->json([
            "meta" => [
                "type" => "array",
                "count" => $collection->count()
            ],
            "data" => $contactHistoriesNormalized
        ]);
    }


    /**
     * @Route(
     *     path="/contacts/history/{history_id}",
     *     requirements={"history_id": "\d+"},
     *     methods={"GET", "PATH"}
     * )
     * @param int                                                          $history_id
     * @param Request                                                      $request
     * @param \Symfony\Component\Serializer\Normalizer\NormalizerInterface $normalizer
     * @param \Src\Component\CommandBus\CommandBus                         $commandBus
     *
     * @return JsonResponse
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    public function contactHistory(
        int                 $history_id,
        Request             $request,
        NormalizerInterface $normalizer,
        CommandBus          $commandBus,
        MessageBusInterface $messageBus
    ): JsonResponse
    {
        if ($request->getMethod() == "GET") {
            $data = $commandBus->get("ContactHistoryGetById")
                ->setup(new Input([
                    "id" => $history_id
                ]))
                ->validate()
                ->handle()
                ->getData();

            $messageBus->dispatch(new SSENotification("contact-history-changed", [], $this->getUser()->getId()));

            return  $this->json($normalizer->normalize($data, null, [
                "status",
                "project",
                "owner"
            ]));
        } else {
            $input = new Input($request->request->all());
            $input->setParameter("id", $history_id);

            $commandBus->get("ContactHistoryEdit")
                ->setup($input)
                ->validate()
                ->handle();

            $messageBus->dispatch(new SSENotification("contact-history-changed", [], $this->getUser()->getId()));

            return $this->json([
                "message" => "Success"
            ]);
        }
    }


    /**
     * Создаёт историю звонка для контакта.
     *
     * @Route(
     *     path="/contacts/{contact_id}/history",
     *     requirements={"contact_id": "\d+"},
     *     methods={"POST"}
     * )
     * @param int                                              $contact_id
     * @param Request                                          $request
     * @param CommandBus                                       $commandBus
     * @param \Symfony\Component\Messenger\MessageBusInterface $messageBus
     *
     * @return Response
     */
    public function createHistory(
        int                 $contact_id,
        Request             $request,
        CommandBus          $commandBus,
        MessageBusInterface $messageBus
    ): Response
    {
        $data = $commandBus
            ->get("ContactHistoryCreate")
            ->setup(new Input(array_merge($request->request->all(), [
                "contact_id" => $contact_id
            ])))
            ->validate()
            ->handle()
            ->getData();

        // Информирую об изменении.
        $messageBus->dispatch(new SSENotification("contact-history-changed", [], $this->getUser()->getId()));

        // Закрыть все задачи контакта.
        $messageBus->dispatch(new CloseAllTasks($contact_id));

        return $this->json($data, 201);
    }


    /**
     * Редактирует параметры истории.
     *
     * @Route(
     *     path="/contacts/history/{history_id}",
     *     requirements={"history_id": "\d+"},
     *     methods={"PATCH"}
     * )
     * @param int                                              $history_id
     * @param Request                                          $request
     * @param CommandBus                                       $commandBus
     * @param \Symfony\Component\Messenger\MessageBusInterface $messageBus
     *
     * @return Response
     */
    public function patchHistory(
        int                 $history_id,
        Request             $request,
        CommandBus          $commandBus,
        MessageBusInterface $messageBus
    ): Response
    {
        $input = new Input($request->request->all());
        $input->setParameter("history_id", $history_id);

        $commandBus
            ->get("ContactHistoryEdit")
            ->setup($input)
            ->handle();

        // Сообщаю браузеру об изменении данных.
        // Так себе конечно.
        $messageBus->dispatch(new SSENotification("contact-history-changed", [], $this->getUser()->getId()));

        return new Response();
    }


    /**
     * @Route(
     *     path="/contacts/history/{history_id}/audio",
     *     requirements={"history_id": "\d+"},
     *     methods={"GET"}
     * )
     * @param int                                               $history_id
     * @param Request                                           $request
     * @param ContactHistoryRepository                          $contactHistoryRepository
     * @param TranslatorInterface                               $translator
     * @param FileCache                                         $fileCache
     * @param \Symfony\Contracts\HttpClient\HttpClientInterface $client
     *
     * @return JsonResponse
     * @throws \Src\Exception\Http\NotFoundException
     * @throws \Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface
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
            return new BinaryFileResponse($fileCache->getFile($file_name), Response::HTTP_OK, [
                "Content-Disposition" => "attachment; filename=\"$file_name\""
            ]);
        } else {
            throw new NotFoundException("Audio file not found in cache ", "audio_not_found");
        }
    }
}
