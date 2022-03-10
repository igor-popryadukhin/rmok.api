<?php


namespace App\Service;


use App\Exception\Http\BadRequestException;
use Symfony\Component\HttpFoundation\InputBag;
use Symfony\Component\HttpFoundation\ParameterBag;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Class RequestValidator
 *
 * @package App\Service
 */
class RequestValidator
{

    private ValidatorInterface $validator;
    private array $groups = [
        "Default",
        "custom"
    ];
    private TranslatorInterface $translator;
    private SerializerInterface $serializer;
    private $constraints;

    /**
     * RequestValidator constructor.
     *
     * @param ValidatorInterface  $validator
     * @param TranslatorInterface $translator
     * @param SerializerInterface $serializer
     */
    public function __construct(
        ValidatorInterface $validator,
        TranslatorInterface $translator,
        SerializerInterface $serializer
    )
    {
        $this->validator = $validator;
        $this->translator = $translator;
        $this->serializer = $serializer;
    }

    /**
     * @param string $input
     * @param bool           $raiseException
     * @param string $objClass
     *
     * @throws BadRequestException
     */
    public function validateJson(string $input, $raiseException = false, $objClass)
    {
        $object = $this->serializer->deserialize($input, $objClass, 'json');
        $violations = $this->validator->validate($object);

        if (!empty($violations->count())) {
            $errors = [];
            foreach ($violations as $violation) {
                $errors[] = [
                    "property_name" => $violation->getPropertyPath(),
                    "message" => $violation->getMessage()
                ];
            }
            throw new BadRequestException(
                $this->translator->trans("Bad request."),
                "bad_request",
                $errors
            );
        }
        return $violations;
    }


    /**
     * @param InputBag|ParameterBag $input
     * @param bool                  $raiseException
     *
     * @throws BadRequestException
     */
    public function validate($input, $raiseException = false)
    {

        $violations = $this->validator->validate($input->all(),
            new Assert\Collection($this->constraints),
            new Assert\GroupSequence($this->groups)
        );

        if ($raiseException) {
            $errors = [];
            foreach ($violations as $violation) {
                $errors[] = [
                    "property_name" => $violation->getPropertyPath(),
                    "message" => $violation->getMessage()
                ];
            }
            throw new BadRequestException(
                $this->translator->trans("Bad request."),
                "bad_request",
                $errors
            );
        }
        return $violations;
    }


    /**
     * @param string $name
     * @param        $constraint
     */
    public function addConstraint(string $name, $constraint)
    {
        $this->constraints[$name] = $constraint;
    }

    /**
     * @param array $groups
     */
    public function setGroups(array $groups): void
    {
        $this->groups = $groups;
    }
}