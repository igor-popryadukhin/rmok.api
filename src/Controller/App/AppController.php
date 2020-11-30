<?php

namespace Src\Controller\App;

use Doctrine\ORM\EntityManagerInterface;
use libphonenumber\PhoneNumberFormat;
use Src\Entity\Organization;
use Src\Entity\OrganizationApp;
use Src\Entity\OrganizationEmail;
use Src\Entity\OrganizationPhone;
use Src\Entity\OrganizationTag;
use Src\Entity\UserRole;
use Src\Exception\Http\BadRequestException;
use Src\Exception\Http\ForbiddenException;
use Src\Exception\Http\NotFoundException;
use Src\Repository\OrganizationRepository;
use Src\Service\RequestValidator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Class AppController
 * @package Src\Controller\App
 * @Route("/apps")
 */
class AppController extends AbstractController
{

	/**
	 * @Route(
	 *     methods={"POST"}
	 * )
	 * @param Request $request
	 * @param OrganizationRepository $organizationRepository
	 * @param EntityManagerInterface $manager
	 * @param UserRole $currentUserRole
	 * @param ValidatorInterface $validator
	 * @param RequestValidator $requestValidator
	 * @param TranslatorInterface $translator
	 * @return Response
	 * @throws BadRequestException
	 * @throws ForbiddenException
	 * @throws NotFoundException
	 */
    public function post(
        Request $request,
        OrganizationRepository $organizationRepository,
        EntityManagerInterface $manager,
		UserRole $currentUserRole,
		ValidatorInterface $validator,
		RequestValidator $requestValidator,
		TranslatorInterface $translator
    )
    {
    	if (!$currentUserRole->isAdmin()) {
			throw new ForbiddenException(
				$translator->trans("You are not authorized to perform this action.", [], null, $request->getLocale())
			);
		}

    	// Проверяю входящий запрос
		$requestValidator->addConstraint("name", [
			new Assert\NotBlank(),
			new Assert\Length([
				"min" => 3,
				"max" => 100,
			])
		]);
		$requestValidator->addConstraint("organization_id", [
			new Assert\NotBlank(),
			new Assert\Positive()
		]);

		$requestValidator->validate($request->request, true);

		$organization = $organizationRepository->find($request->get("organization_id", 0));

    	if (!$organization instanceof Organization) {
			throw new NotFoundException(
				$translator->trans("You are not authorized to perform this action.", [], null, $request->getLocale()),
				"organization_not_found"
			);
		}

        $organizationApp = new OrganizationApp();
        $organizationApp->setName($request->get("name"));
        $organizationApp->setOrganization($organization);

        // Tags
        foreach ($request->get("tags", []) as $item) {
            if (is_numeric($item)) {
                $tag = $organizationTagRepository->find($item);
				$organizationApp->addTag($tag);
            } else {
                $tag = new OrganizationTag();
                $tag->setName($item);
            }

            if ($tag instanceof OrganizationTag) {
                $organizationApp->addTag($tag);
                $tag->setOrganization($organizationApp);
            }
        }

        // Emails
        foreach ($request->get("emails", []) as $item) {
            $email = new OrganizationEmail();
            $email->setLabel($item["label"]);
            $email->setValue($item["value"]);
			$email->setOrganization($organizationApp);

            $organizationApp->addEmail($email);
        }

        // Phones
        $phoneUtil = $libPhoneNumber->getPhoneUtil();
        foreach ($request->get("phones", []) as $item) {
            if (!$libPhoneNumber->validate($item["value"], $phoneUtil->getRegionCodeForCountryCode($item["country_calling_code"]))) {
                throw new BadRequestException("Invalid phone number", "invalid_phone_number");
            }

            $phoneNumber = $libPhoneNumber->parsePhoneNumber($item["value"]);

            $phone = new OrganizationPhone();
            $phone->setLabel($item["label"]);
            $phone->setValue($phoneUtil->format($phoneNumber, PhoneNumberFormat::E164));
            $phone->setInternational($phoneUtil->format($phoneNumber, PhoneNumberFormat::INTERNATIONAL));
            $phone->setCountryCallingCode($item["country_calling_code"]);
            $phone->setCountryCode($item["country_code"]);
            $phone->setOrganization($organizationApp);

            $organizationApp->addPhone($phone);
        }

        $manager->persist($organizationApp);
        $manager->flush();

        return new Response("", Response::HTTP_CREATED);
    }
}
