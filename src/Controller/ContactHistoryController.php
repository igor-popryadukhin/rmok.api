<?php

namespace App\Controller;

use App\Classes\AbstractController;
use App\Component\CommandBus\CommandBus;
use App\Component\CommandBus\Input\Input;
use App\Exception\Http\NotFoundException;
use App\Service\SSEPublisherService;
use SplFileInfo;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class ContactHistoryController extends AbstractController
{
    /**
     * Получить историю контакта по идентификатору.
     */
    #[Route(
        path: '/contacts/{id}/history',
        methods: ['GET']
    )]
    public function getContactHistory(
        int $id,
        Request $request,
        CommandBus $commandBus
    ): JsonResponse {
        $input = new Input($request->query->all());
        $input->setParameter('id', $id);

        return $this->json(
            $commandBus
            ->get('ContactGetContactHistoryById')
            ->setup($input)
            ->validate()
            ->handle()
            ->getData()
        );
    }

    /**
     * Создаёт историю звонка для контакта.
     */
    #[Route(
        path: '/contacts/{id}/history',
        methods: ['POST']
    )]
    public function createContactHistory(
        string $id,
        Request $request,
        CommandBus $commandBus,
        SSEPublisherService $SSEPublisherService
    ): Response {
        $data = $commandBus
            ->get('ContactHistoryCreate')
            ->setup(new Input(array_merge($request->request->all(), [
                'contact_id' => $id,
            ])))
            ->validate()
            ->handle()
            ->getData();

        // Информирую об изменении.
        $SSEPublisherService->emit(
            name: 'contact:history:changed',
            uuid: $this->getUser()->getUuid()->toString(),
            async: true
        );

        return $this->json($data, 201);
    }

    /**
     * Частичное обновлене данных указанного контакта.
     */
    #[Route(
        path: '/contacts/history/{history_id}',
        methods: ['GET']
    )]
    public function contactHistory(
        string $history_id,
        Request $request,
        NormalizerInterface $normalizer,
        CommandBus $commandBus,
        SSEPublisherService $SSEPublisherService
    ): JsonResponse {
        $data = $commandBus->get('ContactHistoryGetById')
            ->setup(new Input([
                'id' => $history_id,
            ]))
            ->validate()
            ->handle()
            ->getData();

        return $this->json($normalizer->normalize($data, null, [
            'status',
            'project',
            'owner',
        ]));
    }

    /**
     * Редактирует данные истории контакта.
     */
    #[Route(
        path: '/contacts/history/{history_id}',
        methods: ['PATCH']
    )]
    public function patchContactsHistory(
        string $history_id,
        Request $request,
        CommandBus $commandBus,
        SSEPublisherService $SSEPublisherService
    ): Response {
        $input = new Input($request->request->all());
        $input->setParameter('history_id', $history_id);

        $commandBus
            ->get('ContactHistoryEdit')
            ->setup($input)
            ->handle();

        $SSEPublisherService->emit(
            name: 'contact:history:changed',
            uuid: $this->getUser()->getUuid()->toString(),
            async: true
        );

        return new Response();
    }

    /**
     * Возвращает бинарные данные аудиозаписи.
     *
     * @throws NotFoundException
     * @throws ClientExceptionInterface
     * @throws RedirectionExceptionInterface
     * @throws ServerExceptionInterface
     * @throws TransportExceptionInterface
     */
    #[Route(path: '/contacts/history/audio/{audio_record_id}', requirements: ['history_id' => '\w+'], methods: ['GET'])]
    public function getAudioRecord(
        string $audio_record_id,
        HttpClientInterface $client
    ): BinaryFileResponse {
        $response = $client->request(
            'GET',
            "https://api.prod.rk-env.ru/callrecording/v1/bycallid/$audio_record_id?api_key=3f8ddc70-d01e-11eb-ba60-19cc747a7e82",
            [
                'max_redirects' => 1,
            ]
        );

        if (200 !== $response->getStatusCode()) {
            throw new NotFoundException('Audio file not found.');
        }

        // Директория для сохранения аудиофайла.
        $audio_record_file_path = $this->getParameter('app.cache_dir').'/audio-records';

        $filesystem = new Filesystem();

        if (!$filesystem->exists($audio_record_file_path)) {
            $filesystem->mkdir($audio_record_file_path);
        }

        // Сохраняю временный файл.
        $temp_pointer = tmpfile();
        fwrite($temp_pointer, $response->getContent(false));
        $filesystem->copy(stream_get_meta_data($temp_pointer)['uri'], "$audio_record_file_path/$audio_record_id", true);
        fclose($temp_pointer);

        $spl = new SplFileInfo("$audio_record_file_path/$audio_record_id");

        $binaryResponse = new BinaryFileResponse($spl->getRealPath(), Response::HTTP_OK);
        $binaryResponse->setPublic();
        $binaryResponse->setMaxAge(3600);
        $binaryResponse->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, "$audio_record_id.mp3");

        return $binaryResponse;
    }
}
