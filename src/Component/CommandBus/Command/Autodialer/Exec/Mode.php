<?php

namespace Src\Component\CommandBus\Command\Autodialer\Exec;

use Doctrine\ORM\EntityManagerInterface;
use Src\Component\CommandBus as CommandBus;
use Src\Component\CommandBus\Command\Autodialer\AbstractExec;
use Src\Entity as Entity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class Mode extends AbstractExec
    implements
    CommandBus\CommandBusHandleInterface,
    CommandBus\CommandBusValidator
{
    public function __construct(
        private EntityManagerInterface $entityManager
    )
    {}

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
                        "params" => [],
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
     * @throws \Exception
     */
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $params = $input->getParameter("params");
        $entity = $this->getRepository(Entity\AutodialerParams::class)
            ->find($input->getParameter("id"));

        $entity->setMode($params["mode"]);

        $this->entityManager->flush();
    }
}