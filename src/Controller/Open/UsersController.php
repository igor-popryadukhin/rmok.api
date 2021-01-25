<?php

namespace Src\Controller\Open;


use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Src\Repository\OrganizationRepository;
use Src\Repository\UserRepository;
use Src\Repository\ProjectRepository;
use Src\Classes\AbstractController;
use Src\Entity\UserRole;
use Src\Exception\Http\BadRequestException;
use Src\Validator\PropertyValidator\Constraints\OpenApiGetUsersScheme;
use Src\Validator\PropertyValidator\PropertyValidator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Monolog\Handler\RotatingFileHandler;
use Monolog\Logger;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Src\Classes\ObjectResult;

/**
 * Class UsersController
 * @package Src\Controller\Open
 * @Route("/users")
 */
class UsersController extends AbstractController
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
     * @param UserRepository $userRepository,
     * @param LoggerInterface $logger,
     * @param NormalizerInterface $normalizer
     * @return JsonResponse
     * @throws BadRequestException
     */
    public function getUsers(
        Request $request,
        PropertyValidator $requestValidator,
        OrganizationRepository $organizationRepository,
        ProjectRepository $projectRepository,
        UserRepository $userRepository,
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
            'Method  - getUsers '.
            'Request - ' . json_encode($request->query->all())
        );

        $all = $request->get("all");
        $violations = $requestValidator->validate(
            $request->query->all(),
            OpenApiGetUsersScheme::class,
            null,
            false,
            $all
        );

        if (count($violations) > 0) {
            foreach ($violations as $violation) {
                $this->errors[] = [
                    "property_name" => $violation->getPropertyPath(),
                    "message" => $violation->getMessage()
                ];
            }
        }

        $projectId      = $request->get("project_id");
        if($all == false){
            $project = $projectRepository->findOneBy(
                [
                    'id'          =>$projectId,
                    'organization'=>$organization
                ]
            );
            if (empty($project)){
                $this->errors[] = ["error" => 'selected Project does not exist'];
            }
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

        if($all){
            $usersObjectResult = $userRepository->findUsers(
                '',
                array(
                    'r_operator'
                ),
                0,
                $organization->getId()
            );

        }else{


            $usersObjectResult = $userRepository->findUsersByProject(
                $projectId,
                array(
                    'role'=>'r_operator'
                )
            );
        }


        $usersNormalized = $normalizer->normalize($usersObjectResult->getData(), "json", [
            AbstractNormalizer::ATTRIBUTES => [
                "id",
                "login",
                "email",
                "firstName",
                "lastName",
                "middleName",
                "role",
                "createdAt",
                "lockedAt",
                "isLocked"
            ],
            AbstractNormalizer::CALLBACKS => [
                "createdAt" => function ($inner) {
                    if ($inner instanceof DateTime) {
                        return $inner->getTimestamp();
                    }
                    return $inner;
                },
                "role" => function ($inner) {

                    if ($inner instanceof UserRole) {
                        return $inner->getName();
                    }
                },
                "lockedAt" => function ($inner) {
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
                "count" => $usersObjectResult->getCount()
            ],
            "data" => $usersNormalized
        ]);

        $this->logger->info(
            'Response - ' .
            'Status - '.'200'.
            $response
        );


        return $response;
    }




}
