<?php

namespace App\Controller\App;

use Doctrine\Common\Collections\Criteria;
use SplFileInfo;
use App\Classes\AbstractController;
use App\Component\CommandBus\CommandBus;
use App\Component\CommandBus\Input\Input;
use App\Entity\Contact;
use App\Entity\ContactHistory;
use App\Exception\Http as Http;
use App\Exception\Http\NotFoundException;
use App\Message\SSEPublisher;
use App\Repository\ContactHistoryRepository;
use App\Repository\ContactRepository;
use App\Service\SSEPublisherService;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Class ContactController
 *
 * @package App\Controller\App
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
     * @param \App\Repository\ContactRepository $contactRepository
     * @param NormalizerInterface               $normalizer
     *
     * @return JsonResponse
     * @throws \App\Exception\Http\NotFoundException
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    public function getHistoryById(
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

        $collection = $contact
            ->getHistory()
            ->matching(Criteria::create()
                ->andWhere(Criteria::expr()->eq("project", $contact->getProject()))
                ->orderBy(["id" => "DESC"])
                ->setFirstResult($request->get("offset", 0))
                ->setMaxResults($request->get("count", 50)));

        $contactHistoriesNormalized = $normalizer->normalize($collection->toArray(), null, ["status", "transform", "contact"]);

        return $this->json([
            "meta" => [
                "type" => "array",
                "count" => $collection->count()
            ],
            "data" => $contactHistoriesNormalized
        ]);
    }


    /**
     * Частичное обновлене данных указанного контакта.
     *
     * @Route(
     *     path="/contacts/history/{history_id}",
     *     requirements={"history_id": "\d+"},
     *     methods={"GET", "PATH"}
     * )
     * @param int                                                          $history_id
     * @param Request                                                      $request
     * @param \Symfony\Component\Serializer\Normalizer\NormalizerInterface $normalizer
     * @param \App\Component\CommandBus\CommandBus                         $commandBus
     * @param \App\Service\SSEPublisherService                             $SSEPublisherService
     *
     * @return JsonResponse
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    public function contactHistory(
        int                 $history_id,
        Request             $request,
        NormalizerInterface $normalizer,
        CommandBus          $commandBus,
        SSEPublisherService $SSEPublisherService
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

            $SSEPublisherService->emit("contact-history-changed", [], $this->getUser()->getId(), true);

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
        SSEPublisherService $SSEPublisherService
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
        $SSEPublisherService->emit("contact-history-changed", [], $this->getUser()->getId(), true);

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
     * @param int                              $history_id
     * @param Request                          $request
     * @param CommandBus                       $commandBus
     * @param \App\Service\SSEPublisherService $SSEPublisherService
     *
     * @return Response
     */
    public function patchHistory(
        int                 $history_id,
        Request             $request,
        CommandBus          $commandBus,
        SSEPublisherService $SSEPublisherService
    ): Response
    {
        $input = new Input($request->request->all());
        $input->setParameter("history_id", $history_id);

        $commandBus
            ->get("ContactHistoryEdit")
            ->setup($input)
            ->handle();

        $SSEPublisherService->emit("contact-history-changed", [], $this->getUser()->getId(), true);

        return new Response();
    }


    /**
     * Возвращает бинарные данные аудиозаписи.
     *
     * @Route(
     *     path="/contacts/history/{history_id}/audio",
     *     requirements={"history_id": "\d+"},
     *     methods={"GET"}
     * )
     * @param int                                               $history_id
     * @param ContactHistoryRepository                          $contactHistoryRepository
     * @param \Symfony\Contracts\HttpClient\HttpClientInterface $client
     *
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse
     * @throws \App\Exception\Http\NotFoundException
     * @throws \Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface
     */
    public function getAudioRecord(
        int                      $history_id,
        ContactHistoryRepository $contactHistoryRepository,
        HttpClientInterface      $client
    ): BinaryFileResponse
    {
        set_time_limit(180);
        $contactHistory = $contactHistoryRepository->find($history_id);

        if (!$contactHistory instanceof ContactHistory) {
            throw new Http\NotFoundException("Audio file not found.");
        }

        $audio_record_id = $contactHistory->getAudioRecordingId();

        $response = $client->request(
            "GET",
            "https://api.prod.rk-env.ru/callrecording/v1/bycallid/$audio_record_id?api_key=3f8ddc70-d01e-11eb-ba60-19cc747a7e82",
            [
                "max_redirects" => 1
            ]
        );

        if ($response->getStatusCode() !== 200) {
            throw new Http\NotFoundException("Audio file not found.");
        }

        // Директория для сохранения аудиофайла.
        $audio_record_file_path = $this->getParameter("app.cache_dir") . "/audio-records";

        $filesystem = new Filesystem();

        if (!$filesystem->exists($audio_record_file_path)) {
            $filesystem->mkdir($audio_record_file_path);
        }

        // Сохраняю временный файл.
        $temp_pointer = tmpfile();
        fwrite($temp_pointer, $response->getContent(false));
        $filesystem->copy(stream_get_meta_data($temp_pointer)["uri"], "$audio_record_file_path/$audio_record_id", true);
        fclose($temp_pointer);

        $spl = new SplFileInfo("$audio_record_file_path/$audio_record_id");

        $binaryResponse = new BinaryFileResponse($spl->getRealPath(), Response::HTTP_OK);
        $binaryResponse->setPublic();
        $binaryResponse->setMaxAge(3600);
        $binaryResponse->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, "$audio_record_id.mp3");

        return $binaryResponse;
    }
}
