<?php

namespace Src\Controller\Open;


use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Src\Exception\Http\ConflictException;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Src\Repository\OrganizationRepository;
use Src\Repository\UserRepository;
use Src\Repository\ContactRepository;
use Src\Repository\ProjectRepository;
use Src\Classes\AbstractController;
use Src\Entity\Contact;
use Src\Entity\ContactEmail;
use Src\Entity\ContactPhone;
use Src\Exception\Http\BadRequestException;
use Src\Validator\PropertyValidator\Constraints\OpenApiPostContactScheme;
use Src\Validator\PropertyValidator\PropertyValidator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Monolog\Handler\RotatingFileHandler;
use Monolog\Logger;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use libphonenumber\PhoneNumberFormat;
use Src\Service\LibPhoneNumber;
use Symfony\Component\HttpFoundation\Response;

/**
 * Class ContactsController
 * @package Src\Controller\Open
 * @Route("/contacts")
 */
class ContactsController extends AbstractController
{

    /**
     * @var array
     */
    private $errors = [];


    /** @var LoggerInterface */
    private $logger;





    /**
     * @Route(methods={"POST"})
     * @param Request $request
     * @param PropertyValidator $requestValidator
     * @param OrganizationRepository $organizationRepository,
     * @param ProjectRepository $projectRepository,
     * @param UserRepository $userRepository,
     * @param LoggerInterface $logger,
     * @param NormalizerInterface $normalizer
     * @return Response
     * @throws BadRequestException
     */
    public function postContact(
        Request $request,
        PropertyValidator $requestValidator,
        ProjectRepository $projectRepository,
        UserRepository $userRepository,
        LoggerInterface $logger,
        NormalizerInterface $normalizer,
        TranslatorInterface $translator,
        EntityManagerInterface $manager,
        LibPhoneNumber $libPhoneNumber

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
            'Method  - postContact '.
            'Request - '.json_encode($request->request->all())
        );

        $violations = $requestValidator->validate(
            $request->request->all(),
            OpenApiPostContactScheme::class,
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

        $projectId      = $request->get("project_id");
        if($projectId){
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

        $userId      = $request->get("user_id");
        if($userId){
            $user = $userRepository->findOneBy(
                [
                    'id'          =>$userId,
                ]
            );
            if (empty($user)){
                $this->errors[] = ["error" => 'selected User does not exist'];
            }elseif(!empty($project)){
                $userInProject = $userRepository->findOneBy(
                    [
                        'id'          =>$userId,
                        'project'     =>$project
                    ]
                );
                if (empty($userInProject)){
                    $this->errors[] = ["error" => 'selected User is busy in other Project'];
                }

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

        $contact = new Contact();
        $contact->setFirstName($request->get("first_name"));
        $contact->setLastName($request->get("last_name"));
        $contact->setMiddleName($request->get("middle_name", null));
        $contact->setCity($request->get("city", null));
        $contact->setRegion($request->get("region", null));
        $contact->setResponsible($userInProject);
        $contact->setOrganization($this->getCurrentOrganization());
        $contact->setProject($project);
        $contact->setExternalId($request->get("external_id"));

        // Emails
        $emails = $request->get("emails", []);
        if(!empty($emails)){
            foreach ($emails as $item) {

                $contactEmail = new ContactEmail();
                $contactEmail->setValue($item["value"]);
                $contactEmail->setLabel($item["label"]);
                $contactEmail->setContact($contact);

                $manager->persist($contactEmail);
            }
        }


        // Phones
        $phones = $request->get("phones", []);
        if (count($phones) < 1){
            $this->errors[] = ["error" => 'At least one phone number must be specified'];
            throw new BadRequestException(
                $translator->trans("Bad request."),
                "bad_request",
                $this->errors
            );
        }
        $iteration = 1;
        $defaultPhone = null;
        foreach ($phones as $item) {

            $number = $libPhoneNumber->parsePhoneNumber($item["value"], $item["country_code"]);

            $contactPhone = new ContactPhone();
            $contactPhone->setRaw($libPhoneNumber->getPhoneUtil()->format($number, PhoneNumberFormat::E164));
            $contactPhone->setCountryCode($item["country_code"]);
            $contactPhone->setCountryCallingCode($number->getCountryCode());
            $contactPhone->setInternational($libPhoneNumber->getPhoneUtil()->format($number, PhoneNumberFormat::INTERNATIONAL));
            $contactPhone->setLabel($item["label"]);
            $contactPhone->setContact($contact);
            $defaultPhone = ($iteration == 1) ? $contactPhone : $defaultPhone;
            $manager->persist($contactPhone);
        }
        $contact->setDefaultPhone($defaultPhone);
        $manager->persist($contact);

        try {
            $manager->flush();
        } catch (\Exception $exception) {
            throw new ConflictException(
                "Contact could not be flushed, OpenApi-ContactsController",
                "conflict");
        }

        $content = json_encode(["contact_id" => $contact->getId()]);

        $this->logger->info(
            'Response - ' .
            'Status - '.'200'.
            $content
        );

        return new Response($content, Response::HTTP_CREATED);
    }




}
