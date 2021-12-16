<?php

namespace App\Component\CommandBus\Command\Autodialer;

use App\Component\CommandBus as CommandBus;
use App\Entity as Entity;
use App\Service\SSEPublisherService;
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
        private SSEPublisherService $SSEPublisher
    )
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
        $autodialer = $this->getRepository(Entity\Autodialer::class)
            ->find($input->getParameter("id"));

        $autodialer->setStatus("process");

        $this->getEntityManager()
            ->persist(
                new Entity\AutodialerJournal($autodialer, $this->getUser(), "Запустил процесс автообзвона")
            );

        $this->SSEPublisher->emitAdministration("autodialer-journal-change", []);

        $this->getEntityManager()->flush();
    }

//    /**
//     * @param \App\Entity\AutodialerParams $object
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