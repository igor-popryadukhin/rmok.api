<?php


namespace Src\Component\CommandBus\Command\Contact;


use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\CommandBusValidator;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Component\CommandBus\Output\OutputInterface;
use Src\Exception\Http\BadRequestException;
use Src\Message\ExportContact;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Validator\Constraints as Assert;


class ContactExport extends AbstractCommand implements CommandBusHandleInterface, CommandBusValidator
{

    private MessageBusInterface $messageBus;

    private string $cacheDir;

    /**
     * @param MessageBusInterface $messageBus
     * @param KernelInterface     $kernel
     */
    public function __construct(MessageBusInterface $messageBus, KernelInterface $kernel)
    {
        $this->messageBus = $messageBus;
        $this->cacheDir = $kernel->getProjectDir() . "/public";
    }

    /**
     * @param InputInterface  $input
     * @param OutputInterface $output
     *
     * @throws \Exception
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {

        $params = [];

        if (count($input->getParameter("target_contacts", [])) > 0) {
            $params["contact_ids"] = $input->getParameter("target_contacts", []);
        } else {
            throw new BadRequestException("Не передан обязательный параметр target_contacts");
        }

        $message = new ExportContact(
            $params,
            $this->cacheDir,
            $input->getParameter("format", "excel"),
            $this->getUser()->getId()
        );

        $this->messageBus->dispatch($message);
    }

    /**
     * Здесь опиши всё, что необходимо проверить до того как данные будут переданы в исполнитель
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
                    "filters" => [
                        new Assert\Optional([
                            new Assert\Type(["array"])
                        ])
                    ],
                    "format" => [
                        new Assert\Type(["string"]),
                        new Assert\Choice([
                            'choices' => ['excel', 'csv']
                        ])
                    ],
                    "target_contacts" => [
                        new Assert\Optional([
                            new Assert\Type(["array"])
                        ])
                    ],

                ])
            );

        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }
}
