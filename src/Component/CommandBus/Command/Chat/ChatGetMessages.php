<?php

namespace App\Component\CommandBus\Command\Chat;

use App\Component\CommandBus;
use App\Entity;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class ChatGetMessages extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    'fields' => [
                        'contact_id' => [
                            new Assert\Required(),
                            new Assert\Positive(),
                        ],
                    ],
                ])
            );
    }

    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output): void
    {
        $messages = $this->getEntityManager()->getRepository(Entity\ChatMessage::class)
            ->fetch(
                contact_id: $input->getParameter('contact_id'),
                offset: $input->getParameter('offset', 0),
                count: $input->getParameter('count', 50),
            );

        $output->write(array_map(fn ($item) => $this->normalize($item), $messages));
    }

    private function normalize(array $item): array
    {
        return $item;
    }
}
