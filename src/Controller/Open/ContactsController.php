<?php

namespace App\Controller\Open;


use Doctrine\ORM\EntityManagerInterface;
use Exception;
use libphonenumber\PhoneNumberFormat;
use Monolog\Handler\RotatingFileHandler;
use Monolog\Logger;
use Psr\Log\LoggerInterface;
use App\Classes\AbstractController;
use App\Entity\Contact;
use App\Entity\ContactEmail;
use App\Entity\ContactPhone;
use App\Entity\ContactTag;
use App\Entity\Project;
use App\Entity\User;
use App\Exception\Http\BadRequestException;
use App\Exception\Http\ConflictException;
use App\Repository\ContactTagRepository;
use App\Repository\ProjectIntegrationSettingsRepository;
use App\Repository\ProjectRepository;
use App\Repository\UserRepository;
use App\Service\ContactsIntegrationService;
use App\Service\LibPhoneNumber;
use App\Service\QueueStrategyCompute;
use App\Validator\PropertyValidator\Constraints\OpenApiPostContactScheme;
use App\Validator\PropertyValidator\PropertyValidator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Class ContactsController
 *
 * @package App\Controller\Open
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
     * @param Request                $request
     * @param PropertyValidator      $requestValidator
     * @param ProjectRepository      $projectRepository ,
     * @param UserRepository         $userRepository    ,
     * @param LoggerInterface        $logger            ,
     * @param TranslatorInterface    $translator
     * @param EntityManagerInterface $manager
     * @param LibPhoneNumber         $libPhoneNumber

     * @param ContactTagRepository   $contactTagRepository
     * @param ProjectIntegrationSettingsRepository $projectIntegrationSettingsRepository
     * @return Response
     * @throws BadRequestException
     * @throws ConflictException
     */
    public function postContact(
        Request $request,
        PropertyValidator $requestValidator,
        ProjectRepository $projectRepository,
        UserRepository $userRepository,
        LoggerInterface $logger,
        TranslatorInterface $translator,
        EntityManagerInterface $manager,
        LibPhoneNumber $libPhoneNumber,
        ContactsIntegrationService $contactsIntegrationService,
        ContactTagRepository $contactTagRepository,
        ProjectIntegrationSettingsRepository $projectIntegrationSettingsRepository,
        QueueStrategyCompute $queueStrategyCompute
    )
    {

        $organization = $this->getCurrentOrganization();
        $this->logger = $logger;
        $rotatingFileHandler = new RotatingFileHandler(
            $this->getParameter("app.logs_openapi_dir") . 'open/log/' . $organization->getName() . '_Organization/OpenApi.log',
            0,
            Logger::INFO,
            true,
            0666
        );
        $rotatingFileHandler->setFilenameFormat('{date}-{filename}', 'Y/m/d');
        $this->logger->pushHandler($rotatingFileHandler);
        $this->logger->info(
            'Method  - postContact ' .
            'Request - ' . json_encode($request->request->all())
        );

        $violations = $requestValidator->validate(
            $request->request->all(),
            OpenApiPostContactScheme::class
        );

        if (count($violations) > 0) {
            foreach ($violations as $violation) {
                $this->errors[] = [
                    "property_name" => $violation->getPropertyPath(),
                    "message" => $violation->getMessage()
                ];
            }
        }

        if ($request->request->has("project_id")) {
            $project = $projectRepository->find($request->get("project_id", 0));
            if (!$project instanceof Project) {
                $this->errors[] = ["error" => 'Project not found'];
            }
        }else{
            if (!$request->request->has("external_project_id")) {
                $this->errors[] = ["error" => 'external_project_id is required'];
            }else{
                $ololo=4;
// @TODO реализовать внутренний подбор подходящего проекта по параметрам 'cross','05','external_project_id'
            }
        }



        if ($request->request->has("user_id")) {
            $user = $userRepository->find($request->get("user_id", 0));
            if (!$user instanceof User) {
                $this->errors[] = ["error" => 'selected User does not exist'];
            }
            // @TODO реализовать проверку, работает ли сейчас указанный юзер, и не превышены ли лимиты
        }else{


            $userId = $contactsIntegrationService->getNextOwner($project->getId());
            if(is_null($userId)){
                $this->errors[] = ["error" => 'there is no operators for lead'];
                return $this->json([
                    "errors" => $this->errors
                ], Response::HTTP_NOT_ACCEPTABLE);

            }else{
                $user = $userRepository->find($userId);
                if (!$user instanceof User) {
                    $this->errors[] = ["error" => 'selected User does not exist'];
                }
            }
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

        $contact = new Contact($this->getCurrentOrganization(), $user);
        $contact->setFirstName($request->get("first_name", null));
        $contact->setLastName($request->get("last_name", null));
        $contact->setMiddleName($request->get("middle_name", null));
        $contact->setCity($request->get("city", null));
        $contact->setRegion($request->get("region", null));
        $contact->setOwner($user);
        $contact->setOrganization($this->getCurrentOrganization());
        $contact->setProject($project);
        $contact->setExternalId($request->get("external_lead_id", null));

        // Emails
        $emails = $request->get("emails", []);
        if (!empty($emails)) {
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
        if (count($phones) < 1) {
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

            $number = $libPhoneNumber->parsePhoneNumber($item["value"], $item["country_code"]); // NOTE: в APP используется 'raw' вместо 'value' TODO: уточнить/стандартизировать

            $contactPhone = new ContactPhone($contact);
            $contactPhone->setRaw($libPhoneNumber->getPhoneUtil()->format($number, PhoneNumberFormat::E164));
            $contactPhone->setCountryCode($item["country_code"]);
            $contactPhone->setCountryCallingCode($number->getCountryCode());
            $contactPhone->setInternational($libPhoneNumber->getPhoneUtil()->format($number, PhoneNumberFormat::INTERNATIONAL));
            $contactPhone->setLabel($item["label"]);
            $defaultPhone = ($iteration == 1) ? $contactPhone : $defaultPhone;
            $manager->persist($contactPhone);
        }
        $contact->setDefaultPhone($defaultPhone);

        // Теги
        if ($request->request->has("tags")) {
            foreach ($request->get("tags", []) as $item) {

                $oldTag = $contactTagRepository->findOneBy([
                    "name" => $item
                ]);

                if ($oldTag instanceof ContactTag) {
                    $contact->addTags($oldTag);
                } else {
                    $contactTag = new ContactTag();
                    $contactTag->setName($item);
                    $contactTag->setColor('#' . str_pad(dechex(mt_rand(0, 0xFFFFFF)), 6, '0', STR_PAD_LEFT));
                    $contactTag->setOrganization($organization);
                    $contactTag->setContact($contact);

                    $contact->addTags($contactTag);

                    $manager->persist($contactTag);
                }
            }
        }
        if ($request->request->has("external_project_id") &&
            $request->request->has("cross") &&
            $request->request->has("half")
        ) {
            $profile = $projectIntegrationSettingsRepository->findOneBy(
                [
                    'externalProjectId' => $request->get("external_project_id")
                ]
            );
            if (!is_null($profile)){
                $tag = $contactsIntegrationService->getTags(
                    $profile,
                    $request->get("cross"),
                    $request->get("half")
                );
                if(!is_null($tag)){
                    $oldTag = $contactTagRepository->findOneBy([
                        "name" => $tag
                    ]);

                    if ($oldTag instanceof ContactTag) {
                        $contact->addTags($oldTag);
                    } else {
                        $contactTag = new ContactTag();
                        $contactTag->setName($tag);
                        $contactTag->setColor('#' . str_pad(dechex(mt_rand(0, 0xFFFFFF)), 6, '0', STR_PAD_LEFT));
                        $contactTag->setOrganization($organization);
                        $contactTag->setContact($contact);

                        $contact->addTags($contactTag);

                        $manager->persist($contactTag);
                    }
                }
            }
        }

        try {
            $manager->persist($contact);
            $manager->flush();

            $queueStrategyCompute->compute($contact);
            $manager->flush();
        } catch (Exception $exception) {
            throw new ConflictException(
                "Contact could not be flushed, OpenApi-ContactsController",
                "conflict");
        }

        $this->logger->info(
            'Response - ' .
            'Status - ' . '200',
            ["id" => $contact->getId()]
        );

        return $this->json([
            "id" => $contact->getId(),
            'operator'=>$user->getId()
        ], Response::HTTP_CREATED);
    }


}
