<?php

namespace App\Component\CommandBus\Command\Chat;

use App\Component\CommandBus as CommandBus;
use App\DBAL\MessageDirectionType;
use App\DBAL\MessageStatusType;
use App\Entity as Entity;
use App\Exception\Http as Http;
use Symfony\Component\Validator\Constraints as Assert;

/**
 *
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class ChatGetMessages extends CommandBus\AbstractCommand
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
                        "contact_id" => [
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
     * @throws \App\Exception\Http\ConflictException
     * @throws \App\Exception\Http\InternalServerError
     */
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $messages = $this->getEntityManager()->getRepository(Entity\ChatMessage::class)
            ->fetch(
                organization_id: $this->getUser()->getOrganization()->getId(),
                contact_id: $input->getParameter("contact_id"),
                offset: $input->getParameter("offset", 0),
                limit: $input->getParameter("count", 50),
            );

        $output->write(array_map(fn($item) => $this->normalize($item), $messages));
    }

    /**
     * @param array $item
     *
     * @return array
     */
    private function normalize(array& $item)
    {
        if (isset($item["created_at"])) {
            $item["created_at"] = \DateTime::createFromFormat("Y-m-d H:i:s", $item["created_at"]);
        }

        if (isset($item["direction"])) {
            $item["direction"] = MessageDirectionType::convert($item["direction"], "php");
        }

        if (isset($item["status"])) {
            $item["status"] = MessageStatusType::convert($item["status"], "php");
        }
        return $item;
    }
}