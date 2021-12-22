<?php

namespace App\Component\CommandBus\Command\Autodialer;

use App\Component\CommandBus as CommandBus;
use App\Entity as Entity;
use Symfony\Component\{Serializer\Normalizer\NormalizerInterface, Validator\Constraints as Assert};

/**
 * Вызовы.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerGetCalls extends CommandBus\AbstractCommand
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
                        "id" => [
                            new Assert\Required(),
                            new Assert\Positive()
                        ],
                        "offset" => [
                            new Assert\Optional([
                                new Assert\PositiveOrZero()
                            ])
                        ],
                        "count" => [
                            new Assert\Optional([
                                new Assert\Positive()
                            ])
                        ]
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
        $callsRepository = $this->getRepository(Entity\AutodialerCall::class);

        $calls = $callsRepository->findBy([
                "autodialer" => $input->getParameter("id")
            ],
            [
                "is_calling" => "DESC"
            ],
                $input->getParameter("count", 30),
                $input->getParameter("offset", 0)
            );

        $callsTotal = $callsRepository->count(["autodialer" => $input->getParameter("id")]);

        $callsData = [];
        foreach ($calls as $item) {
            $callsData[] = $this->objectNormalizer->normalize($item);
        }

        $output->write([
            "meta" => [
                "count" => $callsTotal
            ],
            "data" => $callsData
        ]);
    }
}
