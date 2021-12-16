<?php

namespace App\Component\CommandBus\Command\Autodialer;

use App\Component\CommandBus as CommandBus;
use App\Entity as Entity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Журнал действий "автодозвона".
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerGetJournal extends CommandBus\AbstractCommand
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
        $journal = $this->getRepository(Entity\AutodialerJournal::class)
            ->findBy([
                "params" => $input->getParameter("id")
            ],
            [
                "id" => "desc"
            ], 50, 0);

        $response = [];
        foreach ($journal as $item) {
            $response[] = $this->normalize($item);
        }
        $output->write($response);
    }

    /**
     * @param \App\Entity\AutodialerJournal $object
     *
     * @return array
     */
    private function normalize(Entity\AutodialerJournal $object): array
    {
        return [
            "id" => $object->getId(),
            "owner" => [
                "id" => $object->getOwner()->getId(),
                "name" => $object->getOwner()->getFullName()
            ],
            "text" => sprintf("%s %s", $object->getOwner()->getFullName(), mb_strtolower($object->getText())),
            "created_at" => $object->getCreatedAt()->getTimestamp(),
        ];
    }
}