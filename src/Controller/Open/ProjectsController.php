<?php

namespace Src\Controller\Open;


use DateTime;
use Doctrine\ORM\EntityManagerInterface;

use Src\Validator\PropertyValidator\Constraints\OpenApiGetProjectsScheme;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Src\Repository\OrganizationRepository;
use Src\Repository\ProjectRepository;
use Src\Classes\AbstractController;
use Src\Exception\Http\BadRequestException;
use Src\Validator\PropertyValidator\PropertyValidator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Monolog\Handler\RotatingFileHandler;
use Monolog\Logger;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;


/**
 * Class ProjectsController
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
     * @param Request $request
     * @param PropertyValidator $requestValidator
     * @param OrganizationRepository $organizationRepository,
     * @param ProjectRepository $projectRepository,
     * @param LoggerInterface $logger,
     * @param NormalizerInterface $normalizer
     * @return JsonResponse
     * @throws BadRequestException
     */
    public function getProjects(
        Request $request,
        PropertyValidator $requestValidator,
        OrganizationRepository $organizationRepository,
        ProjectRepository $projectRepository,
        LoggerInterface $logger,
        NormalizerInterface $normalizer,
        TranslatorInterface $translator
    )
    {
        $organization   = $this->getCurrentOrganization();
        $this->logger = $logger;
        $rotatingFileHandler = new RotatingFileHandler(
            $this->getParameter("app.logs_openapi_dir").'open/log/'.$organization->getName().'_Organization/OpenApi.log',
            0,
            Logger::INFO, true, 0666
        );
        $rotatingFileHandler->setFilenameFormat('{date}-{filename}', 'Y/m/d');
        $this->logger->pushHandler($rotatingFileHandler);
        $this->logger->info(
            'Method  - getProjects '.
            'Request - ' . json_encode($request->query->all())
        );


        $violations = $requestValidator->validate(
            $request->query->all(),
            OpenApiGetProjectsScheme::class,
            null,
            false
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
                    'organization'=>$organization
                ]
            );
            if ( count($projects) < 1){
                $this->errors[] = ["error" => 'There are no Active Projects in your Organization'];
            }


        if (count($this->errors) > 0) {
            $this->logger->error(
                'Response - ' .
                'Status -'.'400'.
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

        $response =  $this->json([
            "meta" => [
                "type" => "array",
                "count" => count($projectsNormalized)
            ],
            "data" => $projectsNormalized
        ]);

        $this->logger->info(
            'Response - ' .
            'Status - '.'200'.
            $response
        );


        return $response;
    }




}
