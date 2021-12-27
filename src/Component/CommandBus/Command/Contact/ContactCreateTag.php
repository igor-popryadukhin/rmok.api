<?php


namespace App\Component\CommandBus\Command\Contact;


use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\CommandBusValidator;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\Entity as Entity;
use App\Exception\Http\BadRequestException;
use App\Exception\Http\UnprocessableEntity;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Validator\Constraints as Assert;


/**
 *
 */
class ContactCreateTag
    extends AbstractCommand
    implements CommandBusHandleInterface, CommandBusValidator
{
    use MatchAgainst;

    private MessageBusInterface $messageBus;

    /**
     * @param MessageBusInterface $messageBus
     */
    public function __construct(MessageBusInterface $messageBus)
    {
        $this->messageBus = $messageBus;
    }

    /**
     *
     * @param InputInterface $input
     * @return void
     * @throws BadRequestException
     */
    public function validate(InputInterface $input)
    {
        $violations = $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "fields" => [
                        "name" => [
                            new Assert\Required(),
                            new Assert\Type("string"),
                        ],
                        "color" => [
                            new Assert\Optional()
                        ]
                    ]
                ])
            );


        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }

    /**
     * @param InputInterface  $input
     * @param OutputInterface $output
     *
     * @throws \Exception
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        $tag = $this->getRepository(Entity\ContactTag::class)->findOneBy(["name" => $input->getParameter("name")]);

        if ($tag instanceof Entity\ContactTag) {
            throw new UnprocessableEntity("Tag \"{$input->getParameter("name")}\" already exists");
        }

        // Создания новых тегов
        $tags = new Entity\ContactTag();
        $tags->setName($input->getParameter("name"));
        $tags->setColor($input->getParameter("color", '#' . str_pad(dechex(mt_rand(0, 0xFFFFFF)), 6, '0', STR_PAD_LEFT)));
        $tags->setOrganization($this->getUser()->getOrganization());

        $this->getEntityManager()->persist($tags);
        $this->getEntityManager()->flush();

        $output->write([
            "id" => $tags->getId()
        ]);
    }
}
