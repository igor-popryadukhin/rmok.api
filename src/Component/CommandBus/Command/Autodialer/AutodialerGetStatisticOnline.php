<?php

namespace App\Component\CommandBus\Command\Autodialer;

use App\Component\CommandBus as CommandBus;
use App\Entity as Entity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Статистика онлайн.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerGetStatisticOnline extends CommandBus\AbstractCommand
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
                        "id" => [
                            new Assert\Required(),
                            new Assert\Positive()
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
        $collection = $this->getRepository(Entity\AutodialerStatsOnline::class)
            ->findBy([
                "autodialer" => $input->getParameter("id")
            ],
            [
                "id" => "desc"
            ], $input->getParameter("count", 50), $input->getParameter("offset", 0));

        $response = [];
        foreach ($collection as $item) {
            $response[] = $this->normalize($item);
        }

        $output->write($response);
    }

    /**
     * @param \App\Entity\AutodialerStatsOnline $object
     *
     * @return array
     */
    private function normalize(Entity\AutodialerStatsOnline $object): array
    {
        return [
            "id" => $object->getId(),
            "text" => $object->getCount(),
            "created_at" => $object->getCreatedAt()->getTimestamp(),
        ];
    }
}