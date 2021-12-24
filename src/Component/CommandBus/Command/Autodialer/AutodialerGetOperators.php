<?php

namespace App\Component\CommandBus\Command\Autodialer;

use App\Component\CommandBus as CommandBus;
use App\Entity as Entity;
use Symfony\Component\{Serializer\Normalizer\NormalizerInterface, Validator\Constraints as Assert};

/**
 * Операторы автодозвона.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerGetOperators extends CommandBus\AbstractCommand
    implements
    CommandBus\CommandBusHandleInterface,
    CommandBus\CommandBusValidator
{
    public function __construct(private NormalizerInterface $objectNormalizer)
    {
    }

    /**
     * @param \App\Component\CommandBus\Input\InputInterface $input
     *
     * @return void
     * @throws \App\Exception\Http\BadRequestException
     */
    public function validate(CommandBus\Input\InputInterface $input)
    {
        $violations = $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "fields" => [
                        "autodialer_id" => [
                            new Assert\Required(),
                            new Assert\Positive()
                        ],
                        "offset" => [
                            new Assert\Optional()
                        ],
                        "count" => [
                            new Assert\Optional()
                        ],
                    ]
                ])
            );


        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }

    /**
     * @param \App\Component\CommandBus\Input\InputInterface   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     *
     * @return void
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $operators = $this->getRepository(Entity\AutodialerOperator::class)
            ->findBy([
                "autodialer" => $input->getParameter("autodialer_id"),
                "excluded" => false
            ],
            [
                "last_call_at" => "DESC"
            ],
                $input->getParameter("count", 50),
                $input->getParameter("offset", 0)
            );

        $operatorsNormalized = [];
        foreach ($operators as $item) {
            $operatorsNormalized[] = $this->normalize($item);
        }

        $output->write([
            "meta" => [
                "count" => $this->getEntityManager()->getRepository(Entity\AutodialerOperator::class)
                    ->count([
                        "autodialer" => $input->getParameter("autodialer_id"),
                        "excluded" => false
                    ])
            ],
            "data" => $operatorsNormalized
        ]);
    }

    /**
     * @param \App\Entity\AutodialerOperator $object
     *
     * @return array
     */
    private function normalize(Entity\AutodialerOperator $object): array
    {
        return [
            "id" => $object->getId(),
            "operator_id" => $object->getUser()->getId(),
            "operator_abbreviation" => $object->getUser()->getAbbreviation(),
            "operator_full_name" => $object->getUser()->getFullName(),
            "operator_first_name" => $object->getUser()->getFirstName(),
            "operator_last_name" => $object->getUser()->getLastName(),
            "operator_middle_name" => $object->getUser()->getMiddleName(),
            "operator_online" => $object->getUser()->isOnline(),
            "operator_status" => $object->getUser()->getStatus(),
            "call_count" => $object->getCallCount(),
            "last_call_at" => $object->getLastCallAt(),
        ];
    }
}
