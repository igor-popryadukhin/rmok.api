<?php

namespace Src\Component\CommandBus\Command\Autodialer;

use Src\Component\CommandBus as CommandBus;
use Src\Entity as Entity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Получает журнал автодозвона
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerGetJournal extends CommandBus\AbstractCommand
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
     * @param \Src\Component\CommandBus\Input\InputInterface   $input
     * @param \Src\Component\CommandBus\Output\OutputInterface $output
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
     * @param \Src\Entity\AutodialerJournal $object
     *
     * @return array
     */
    private function normalize(Entity\AutodialerJournal $object): array
    {
        $normalized = [
            "id" => $object->getId(),
            "owner" => [
                "id" => $object->getOwner()->getId(),
                "name" => $object->getOwner()->getFullName()
            ],
            "text" => sprintf("%s %s", $object->getOwner()->getFullName(), mb_strtolower($object->getText())),
            "created_at" => $object->getCreatedAt()->getTimestamp(),
        ];

        return $normalized;
    }
}