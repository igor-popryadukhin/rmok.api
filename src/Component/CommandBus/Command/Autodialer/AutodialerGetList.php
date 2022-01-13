<?php

namespace App\Component\CommandBus\Command\Autodialer;

use App\Component\Autodialer\DBAL\CallStateProgressType;
use App\Component\CommandBus as CommandBus;
use App\Entity\Autodialer;
use App\Entity\AutodialerCall;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Список параметров "автодозвона".
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerGetList extends CommandBus\AbstractCommand
    implements
    CommandBus\CommandBusHandleInterface,
    CommandBus\CommandBusValidator
{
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
                        "q" => [
                            new Assert\Optional([
                                new Assert\Type("string")
                            ])
                        ],
                        "offset" => [
                            new Assert\Optional([
                                new Assert\PositiveOrZero()
                            ])
                        ],
                        "count" => [
                            new Assert\Optional([
                                new Assert\Positive(),
                                new Assert\Length(["max" => 1000, "min" => 1])
                            ])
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
     */
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        /** @var \App\Repository\AutodialerParamsRepository $repository */
        $repository = $this->getRepository(Autodialer::class);
        $paginator = $repository->getAll();

        $output->write([
            "meta" => [
                "count" => $paginator->count(),
                "count_active" => $repository->count(["status" => "process"])
            ],
            "data" => array_map(fn($e) => $this->normalize($e), $paginator->getQuery()->getResult())
        ]);
    }

    /**
     * @param \App\Entity\Autodialer $object
     *
     * @return array
     */
    private function normalize(Autodialer $object): array
    {
        return [
            "id" => $object->getId(),
            "name" => $object->getName(),
            "status" => $object->getStatus(),
            "mode" => $object->getMode(),
            "contacts_count" => $object->getContactsCount(),
            "percentage_completed_calls" => $object->getCompletedCasesPercentage()
        ];
    }
}
