<?php

namespace Src\Component\CommandBus\Command\Autodialer;

use Src\Component\CommandBus as CommandBus;
use Src\Entity\AutodialerParams;
use Symfony\Component\Validator\Constraints as Assert;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerGetList extends CommandBus\AbstractCommand
    implements
    CommandBus\CommandBusHandleInterface,
    CommandBus\CommandBusValidator
{
    /**
     * @param \Src\Component\CommandBus\Input\InputInterface $input
     *
     * @return void
     * @throws \Src\Exception\Http\BadRequestException
     */
    public function validate(CommandBus\Input\InputInterface $input)
    {
        $violations = $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "fields" => [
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
     * @param \Src\Component\CommandBus\Input\InputInterface   $input
     * @param \Src\Component\CommandBus\Output\OutputInterface $output
     *
     * @return void
     */
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        /** @var \Src\Repository\AutodialerParamsRepository $repository */
        $repository = $this->getRepository(AutodialerParams::class);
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
     * @param \Src\Entity\AutodialerParams $object
     *
     * @return array
     */
    private function normalize(AutodialerParams $object): array
    {
        $normalized = [
            "id" => $object->getProject()->getId(),
            "name" => $object->getProject()->getName(),
            "status" => $object->getStatus(),
            "mode" => $object->getMode(),
        ];

        return $normalized;
    }
}