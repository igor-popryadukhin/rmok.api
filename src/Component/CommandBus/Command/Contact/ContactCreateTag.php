<?php

namespace App\Component\CommandBus\Command\Contact;

use App\Component\CommandBus;
use App\Entity;
use App\Exception\Http\UnprocessableEntity;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

class ContactCreateTag extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    use MatchAgainst;

    private MessageBusInterface $messageBus;

    public function __construct(MessageBusInterface $messageBus)
    {
        $this->messageBus = $messageBus;
    }

    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    'fields' => [
                        'name' => [
                            new Assert\Required(),
                            new Assert\Type('string'),
                        ],
                        'color' => [
                            new Assert\Optional(),
                        ],
                    ],
                ])
            );
    }

    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $tag = $this->getRepository(Entity\ContactTag::class)->findOneBy(['name' => $input->getParameter('name')]);

        if ($tag instanceof Entity\ContactTag) {
            throw new UnprocessableEntity("Tag \"{$input->getParameter('name')}\" already exists");
        }

        // Создания новых тегов
        $tags = new Entity\ContactTag(
            name: $input->getParameter('name'),
            color: $input->getParameter('color', '#'.str_pad(dechex(mt_rand(0, 0xFFFFFF)), 6, '0', STR_PAD_LEFT)),
            organization: $this->getUser()->getOrganization()
        );
        $tags->setName($input->getParameter('name'));
        $tags->setColor($input->getParameter('color', '#'.str_pad(dechex(mt_rand(0, 0xFFFFFF)), 6, '0', STR_PAD_LEFT)));

        $this->getEntityManager()->persist($tags);
        $this->getEntityManager()->flush();

        $output->write([
            'id' => $tags->getId(),
        ]);
    }
}
