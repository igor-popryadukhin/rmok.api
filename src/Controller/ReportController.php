<?php

namespace App\Controller;

use App\Classes\AbstractController;
use App\Component\CommandBus\CommandBus;
use App\Component\CommandBus\Input\Input;
use App\Entity;
use App\Exception\Http;
use App\Repository\ReportRepository;
use App\Service\StringUtils;
use Doctrine\ORM\EntityManagerInterface;
use SplFileInfo;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Class ReportController.
 */
#[Route(path: '/reports')]
class ReportController extends AbstractController
{
    #[Route(path: '/{type}', methods: ['GET'])]
    public function getReports(
        string $type,
        CommandBus $commandBus,
        Request $request
    ): JsonResponse {
        $input = new Input($request->query->all());
        $input->setParameter('owner_id', $this->getUser()->getId());
        $input->setParameter('type', $type);

        return $this->json($commandBus
            ->get('ReportGet')
            ->setup($input)
            ->validate()
            ->handle()
            ->getData());
    }

    /**
     * @throws \App\Exception\Http\NotFoundException
     */
    #[Route(path: '/{type}', methods: ['POST'])]
    public function makeReports(
        string $type,
        CommandBus $commandBus,
        Request $request,
        StringUtils $stringUtils
    ): Response {
        // Формирую имя службы/сервиса отчётов
        $name = 'Report'.$stringUtils->stringToPascalCase($type).'Create';

        if (!$commandBus->has($name)) {
            throw new Http\NotFoundException('The report is not available.');
        }

        $input = new Input();

        if ($this->isGranted('ROLE_ADMIN') || $this->isGranted('ROLE_RCC')) {
            $input->setParameters($request->request->all());
        } else {
            $input->setParameters($request->request->all());
            $input->setParameter('owner_id', $this->getUser()->getId());
        }

        $commandBus
            ->get($name)
            ->setup($input)
            ->validate()
            ->handle();

        return new Response('', 202);
    }

    /**
     * @throws \App\Exception\Http\NotFoundException
     */
    #[Route(path: '/{id}', methods: ['DELETE'])]
    public function deleteReports(
        string $id,
        ReportRepository $reportRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $report = $reportRepository->find($id);

        if (!$report instanceof Entity\Report) {
            throw new Http\NotFoundException('Report not found');
        }

        $entityManager->remove($report);
        $entityManager->flush();

        return new Response('', 200);
    }

    /**
     * @throws \App\Exception\Http\NotFoundException
     */
    #[Route(path: '/{report_id}/download', methods: ['GET'])]
    public function downloadFile(
        int $report_id,
        EntityManagerInterface $entityManager,
        ReportRepository $reportRepository,
        KernelInterface $kernel
    ): BinaryFileResponse {
        $report = $reportRepository->find($report_id);

        if (!$report instanceof Entity\Report) {
            throw new Http\NotFoundException('Not found');
        }

        $report->setIsNew(false);

        $pFileName = sprintf(
            '%s/data/reports/%d/%s',
            $kernel->getProjectDir(),
            $report->getOwner()->getId(),
            $report->getFileName()
        );

        $filesystem = new Filesystem();
        if (!$filesystem->exists($pFileName)) {
            $entityManager->remove($report);
            $entityManager->flush();

            throw new Http\NotFoundException('Not found');
        }

        $entityManager->flush();

        $spl = new SplFileInfo($pFileName);

        $attachment_name = sprintf('%s.%s', $report->getCreatedAt()->format('Y-m-d H_m_s'), $spl->getExtension());

        $binaryResponse = new BinaryFileResponse($pFileName, Response::HTTP_OK, [
            'File-Name' => $attachment_name,
        ]);
        $binaryResponse->setPublic();
        $binaryResponse->setMaxAge(3600);
        $binaryResponse->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $attachment_name);

        return $binaryResponse;
    }
}
