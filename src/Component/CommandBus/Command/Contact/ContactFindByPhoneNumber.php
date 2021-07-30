<?php

namespace Src\Component\CommandBus\Command\Contact;

use Exception;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;
use Src\Classes\Functions;
use Src\Classes\Helper;
use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusBeforeHandle;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\CommandBusValidator;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Entity as Entity;
use Src\Exception\Http\AccessDeniedException;
use Src\Exception\Http\ConflictException;
use Src\Security\Voter\ContactVoter;
use Symfony\Component\Validator\Constraints as Assert;
use Src\Exception\Http\UnprocessableEntity;
use Src\Service\LibPhoneNumber;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 *
 */
class ContactFindByPhoneNumber extends AbstractCommand implements CommandBusHandleInterface, CommandBusValidator
{
    /**
     * @param \Src\Component\CommandBus\Input\InputInterface $input
     *
     * @return mixed
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    public function handle(InputInterface $input)
    {
        /** @var \Src\Repository\ContactRepository $contactRepository */
        $contactRepository = $this->getRepository(Entity\Contact::class);

        // Поиск только по номеру
        $contactPhoneQuery = $contactRepository->findByPhoneNumber($input->getParameter("q"));

        $fields = Functions::explode(",", $input->getParameter("fields", ""), PHP_INT_MAX, 'trim');
        $fields[] = 'last_status';

        return $this->json([
            "meta" => [
                "type" => "array",
                "count" => $contactPhoneQuery->count()
            ],
            "data" => $this->normalizer->normalize($contactPhoneQuery->getQuery()->getResult(), null, $fields)
        ]);
    }

    /**
     * Здесь опиши всё, что необходимо проверить до того как данные будут переданы в исполнитель
     *
     * @param InputInterface $input
     *
     * @return mixed
     */
    public function validate(InputInterface $input)
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "fields" => [
                        "q" => [
                            new Assert\NotBlank(),
                        ],
                        "fields" => [
                            new Assert\Optional([
                                new Assert\Type("string")
                            ])
                        ]
                    ]
                ])
            );
    }

    /**
     *
     */
    public function finallyHandle ()
    {
        // Метод будет вызван после выполнения handle функции
    }

    /**
     * @param string $text
     * @param string $defaultRegion
     *
     * @return bool
     */
    private function ValidatePhoneNumber(string $text, $defaultRegion = "RU"): bool
    {
        $util = PhoneNumberUtil::getInstance();
        try {
            return $util->isValidNumber($util->parse($text, $defaultRegion));
        } catch (Exception $exception) {
            return false;
        }
    }
}