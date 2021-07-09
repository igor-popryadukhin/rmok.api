<?php

namespace Src\Controller\Open;


use DateTime;
use Monolog\Handler\RotatingFileHandler;
use Monolog\Logger;
use Psr\Log\LoggerInterface;
use Src\Classes\AbstractController;
use Src\Exception\Http\BadRequestException;
use Src\Repository\ProjectIntegrationSettingsRepository;
use Src\Repository\ProjectRepository;
use Src\Validator\PropertyValidator\Constraints\OpenApiGetProjectsScheme;
use Src\Validator\PropertyValidator\Constraints\OpenApiCheckProjectsScheme;
use Src\Validator\PropertyValidator\PropertyValidator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;


/**
 * Class ProjectsController
 *
 * @package Src\Controller\Open
 * @Route("/projects")
 */
class ProjectsController extends AbstractController
{

    /**
     * @var array
     */
    private $errors = [];


    /** @var LoggerInterface */
    private $logger;


    /**
     * @Route(methods={"GET"})
     * @param Request             $request
     * @param PropertyValidator   $requestValidator
     * @param ProjectRepository   $projectRepository ,
     * @param LoggerInterface     $logger            ,
     * @param NormalizerInterface $normalizer
     * @param TranslatorInterface $translator
     *
     * @return JsonResponse
     * @throws BadRequestException
     * @throws ExceptionInterface
     */
    public function getProjects(
        Request $request,
        PropertyValidator $requestValidator,
        ProjectRepository $projectRepository,
        LoggerInterface $logger,
        NormalizerInterface $normalizer,
        TranslatorInterface $translator
    )
    {
        $organization = $this->getCurrentOrganization();
        /*$this->logger = $logger;
        $rotatingFileHandler = new RotatingFileHandler(
            $this->getParameter("app.logs_openapi_dir") . 'open/log/' . $organization->getName() . '_Organization/OpenApi.log',
            0,
            Logger::INFO, true, 0666
        );
        $rotatingFileHandler->setFilenameFormat('{date}-{filename}', 'Y/m/d');
        $this->logger->pushHandler($rotatingFileHandler);
        $this->logger->info(
            'Method  - getProjects ' .
            'Request - ' . json_encode($request->query->all())
        );*/


        $violations = $requestValidator->validate(
            $request->query->all(),
            OpenApiGetProjectsScheme::class
        );

        if (count($violations) > 0) {
            foreach ($violations as $violation) {
                $this->errors[] = [
                    "property_name" => $violation->getPropertyPath(),
                    "message" => $violation->getMessage()
                ];
            }
        }

        $projects = $projectRepository->findBy(
            [
                'organization' => $organization
            ]
        );
        if (count($projects) < 1) {
            $this->errors[] = ["error" => 'There are no Active Projects in your Organization'];
        }


        if (count($this->errors) > 0) {
            $this->logger->error(
                'Response - ' .
                'Status -' . '400' .
                json_encode($this->errors)
            );
            throw new BadRequestException(
                $translator->trans("Bad request."),
                "bad_request",
                $this->errors
            );
        }
        $projectsNormalized = $normalizer->normalize($projects, "json", [
            AbstractNormalizer::ATTRIBUTES => [
                "id",
                "name",
                "comment",
                "createdAt"
            ],
            AbstractNormalizer::CALLBACKS => [
                "createdAt" => function ($inner) {
                    if ($inner instanceof DateTime) {
                        return $inner->getTimestamp();
                    }
                    return $inner;
                }
            ]
        ]);

        $response = $this->json([
            "meta" => [
                "type" => "array",
                "count" => count($projectsNormalized)
            ],
            "data" => $projectsNormalized
        ]);

        /*$this->logger->info(
            'Response - ' .
            'Status - ' . '200' .
            $response
        );*/


        return $response;
    }

    /**
     * @Route(
     *     path="/check",
     *
     *     methods={"GET"}
     * )
     * @param Request             $request
     * @param PropertyValidator   $requestValidator
     * @param ProjectRepository   $projectRepository
     * @param ProjectIntegrationSettingsRepository $projectIntegrationSettingsRepository
     * @param LoggerInterface     $logger
     * @param NormalizerInterface $normalizer
     * @param TranslatorInterface $translator
     *
     * @return JsonResponse
     * @throws BadRequestException
     * @throws ExceptionInterface
     */
    public function checkProject(
        Request $request,
        PropertyValidator $requestValidator,
        ProjectRepository $projectRepository,
        ProjectIntegrationSettingsRepository $projectIntegrationSettingsRepository,
        LoggerInterface $logger,
        NormalizerInterface $normalizer,
        TranslatorInterface $translator
    )
    {

        $organization = $this->getCurrentOrganization();


       /* $this->logger = $logger;
        $rotatingFileHandler = new RotatingFileHandler(
            $this->getParameter("app.logs_openapi_dir") . 'open/log/' . $organization->getName() . '_Organization/OpenApi.log',
            0,
            Logger::INFO, true, 0666
        );
        $rotatingFileHandler->setFilenameFormat('{date}-{filename}', 'Y/m/d');
        $this->logger->pushHandler($rotatingFileHandler);
        $this->logger->info(
            'Method  - getProjects ' .
            'Request - ' . json_encode($request->query->all())
        );*/


        $violations = $requestValidator->validate(
            $request->query->all(),
            OpenApiCheckProjectsScheme::class
        );

        if (count($violations) > 0) {
            foreach ($violations as $violation) {
                $this->errors[] = [
                    "property_name" => $violation->getPropertyPath(),
                    "message" => $violation->getMessage()
                ];
            }
        }

        $projects = $projectRepository->findBy(
            [
                'organization' => $organization
            ]
        );
        if (count($projects) < 1) {
            $this->errors[] = ["error" => 'There are no Active Projects in your Organization'];
        }

        $profiles = $projectIntegrationSettingsRepository->findBy(
            [
                'externalProjectId' => $request->get("id"),
               // 'active'=> '1'
            ]
        );
        $profile = $profiles['0'];
        if (is_null($profiles['0'])) {
            $this->errors[] = ["error" => 'There are no Integration settings for this Project'];
        }else{
            $mainProject = $profile->getMainProject();
            $crossProject = $profile->getCrossProject();
            $halfProject = $profile->getHalfProject();
            $halfCrossProject = $profile->getHalfCrossProject();
            $mainProjectId= (!is_null($mainProject))?$mainProject->getId():null;
            $crossProjectId= (!is_null($crossProject))?$crossProject->getId():null;
            $halfProjectId= (!is_null($halfProject))?$halfProject->getId():null;
            $halfCrossProjectId= (!is_null($halfCrossProject))?$halfCrossProject->getId():null;
            if (is_null($mainProjectId) &&
                is_null($crossProjectId) &&
                is_null($halfProjectId) &&
                is_null($halfCrossProjectId)){
                $this->errors[] = ["error" => 'There are no Integration settings for this Project, but profile exist'];
            }
        }

        if (count($this->errors) > 0) {
            /*$this->logger->error(
                'Response - ' .
                'Status -' . '400' .
                json_encode($this->errors)
            );*/
            throw new BadRequestException(
                $translator->trans("Bad request."),
                "bad_request",
                $this->errors
            );
        }
        $info = array();

        if (!is_null($mainProjectId)) $info['main']=$mainProjectId;
        if (!is_null($crossProjectId)) $info['cross']=$crossProjectId;
        if (!is_null($halfProjectId)) $info['half']=$halfProjectId;
        if (!is_null($halfCrossProjectId)) $info['half_cross']=$halfCrossProjectId;

        $response = $this->json([
            "meta" => [
                "type" => "array",
                "count" => count($info)
            ],
            "data" => $info
        ]);
/*
        $this->logger->info(
            'Response - ' .
            'Status - ' . '200' .
            $response
        );*/


        return $response;
    }


}
