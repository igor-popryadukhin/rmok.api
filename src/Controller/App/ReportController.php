<?php

namespace Src\Controller\App;

use Doctrine\ORM\EntityManagerInterface;
use SplFileInfo;
use Src\Classes\AbstractController;
use Src\Component\CommandBus\CommandBus;
use Src\Component\CommandBus\Input\Input;
use Src\Entity as Entity;
use Src\Exception\Http as Http;
use Src\Repository\ReportRepository;
use Src\Service\StringUtils;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Class ReportController
 *
 * @package Src\Controller\App
 * @Route("/reports")
 */
class ReportController extends AbstractController
{
    /**
     * @Route(
     *     path="/{type}",
     *     methods={"GET"}
     * )
     * @param string     $type
     * @param CommandBus $commandBus
     * @param Request    $request
     *
     * @return JsonResponse
     */
    public function getReports(
        string     $type,
        CommandBus $commandBus,
        Request    $request
    ): JsonResponse
    {
        $input = new Input($request->query->all());
        $input->setParameter("owner_id", $this->getUser()->getId());
        $input->setParameter("type", $type);

        return $this->json($commandBus
            ->get("ReportGet")
            ->setup($input)
            ->validate()
            ->handle()
            ->getData());
    }

    /**
     * @Route(
     *     path="/{type}",
     *     methods={"POST"}
     * )
     * @param string                   $type
     * @param CommandBus               $commandBus
     * @param Request                  $request
     * @param \Src\Service\StringUtils $stringUtils
     *
     * @return \Symfony\Component\HttpFoundation\Response
     * @throws \Src\Exception\Http\NotFoundException
     */
    public function makeReports(
        string      $type,
        CommandBus  $commandBus,
        Request     $request,
        StringUtils $stringUtils
    ): Response
    {
        // Формирую имя службы/сервиса отчётов
        $name = "Report" . $stringUtils->stringToPascalCase($type) . "Create";

        if (!$commandBus->has($name)) {
            throw new Http\NotFoundException("The report is not available.");
        }

        $input = new Input();

        if ($this->isGranted('ROLE_ADMIN') || $this->isGranted('ROLE_RCC')) {
            $input->setParameters($request->request->all());
        } else {
            $input->setParameters($request->request->all());
            $input->setParameter("owner_id", $this->getUser()->getId());
        }

        $commandBus
            ->get($name)
            ->setup($input)
            ->validate()
            ->handle();

        return new Response("", 202);
    }

    /**
     * @Route(
     *     path="/{id}",
     *     methods={"DELETE"}
     * )
     * @param string                               $id
     * @param \Src\Repository\ReportRepository     $reportRepository
     * @param \Doctrine\ORM\EntityManagerInterface $entityManager
     *
     * @return \Symfony\Component\HttpFoundation\Response
     * @throws \Src\Exception\Http\NotFoundException
     */
    public function deleteReports(
        string                 $id,
        ReportRepository       $reportRepository,
        EntityManagerInterface $entityManager
    ): Response
    {
        $report = $reportRepository->find($id);

        if (!$report instanceof Entity\Report) {
            throw new Http\NotFoundException("Report not found");
        }

        $entityManager->remove($report);
        $entityManager->flush();

        return new Response("", 200);
    }

    /**
     * @Route(
     *     path="/{report_id}/download",
     *     methods={"GET"}
     * )
     * @param int                                           $report_id
     * @param \Doctrine\ORM\EntityManagerInterface          $entityManager
     * @param \Src\Repository\ReportRepository              $reportRepository
     * @param \Symfony\Component\HttpKernel\KernelInterface $kernel
     *
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse
     * @throws \Src\Exception\Http\NotFoundException
     */
    public
    function downloadFile(
        int                    $report_id,
        EntityManagerInterface $entityManager,
        ReportRepository       $reportRepository,
        KernelInterface        $kernel
    ): BinaryFileResponse
    {
        $report = $reportRepository->find($report_id);

        if (!$report instanceof Entity\Report) {
            throw new Http\NotFoundException("Not found");
        }

        $report->setIsNew(false);

        $pFileName = sprintf("%s/data/reports/%d/%s",
            $kernel->getProjectDir(),
            $report->getOwner()->getId(),
            $report->getFileName()
        );

        $filesystem = new Filesystem();
        if (!$filesystem->exists($pFileName)) {
            $entityManager->remove($report);
            $entityManager->flush();

            throw new Http\NotFoundException("Not found");
        }

        $entityManager->flush();

        $spl = new SplFileInfo($pFileName);

        $attachment_name = sprintf("%s.%s", $report->getCreatedAt()->format("Y-m-d H_m_s"), $spl->getExtension());

        $binaryResponse = new BinaryFileResponse($pFileName, Response::HTTP_OK, [
            "File-Name" => $attachment_name
        ]);
        $binaryResponse->setPublic();
        $binaryResponse->setMaxAge(3600);
        $binaryResponse->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $attachment_name);

        return $binaryResponse;
    }

}
