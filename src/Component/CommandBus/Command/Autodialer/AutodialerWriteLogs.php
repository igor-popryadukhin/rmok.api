<?php

namespace Src\Component\CommandBus\Command\Autodialer;

use Src\Component\CommandBus as CommandBus;
use Src\Entity as Entity;
use Src\Service\SSENotification;
use Symfony\Component\Validator\Constraints as Assert;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerWriteLogs extends CommandBus\AbstractCommand
    implements
    CommandBus\CommandBusHandleInterface,
    CommandBus\CommandBusValidator
{
    public function __construct(
        private SSENotification $SSENotification
    )
    {
    }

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
        $autodialer = $this->getRepository(Entity\AutodialerParams::class)
            ->find($input->getParameter("id"));

        $autodialer->setStatus("process");

        $this->getEntityManager()
            ->persist(
                new Entity\AutodialerJournal($autodialer, $this->getUser(), "Запустил процесс автообзвона")
            );

        $this->SSENotification->emitAdministration("autodialer-journal-change", []);

        $this->getEntityManager()->flush();
    }

//    /**
//     * @param \Src\Entity\AutodialerParams $object
//     *
//     * @return array
//     */
//    private function normalize(AutodialerParams $object): array
//    {
//        $normalized = [
//            "id" => $object->getId(),
//            "name" => $object->getName(),
//            "status" => $object->getStatus(),
//            "mode" => $object->getMode(),
//        ];
//
//        return $normalized;
//    }
}