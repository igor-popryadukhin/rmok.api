<?php

namespace App\Component\CommandBus\Command\Autodialer;

use App\Component\CommandBus as CommandBus;
use App\DBAL\AutodialerProcessStatusType;
use App\Entity as Entity;
use App\Exception\Http as Http;
use App\Service\PHPAMIClientService;
use Doctrine\Common\Collections\Criteria;
use PHPAMI\Action as Action;
use Symfony\Component\{Validator\Constraints as Assert};

/**
 * Исключает оператора автодозвона.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerExcludeOperators extends CommandBus\AbstractCommand
    implements
    CommandBus\CommandBusHandleInterface,
    CommandBus\CommandBusValidator
{
    public function __construct(private PHPAMIClientService $phpAMIClientService)
    {
        $this->phpAMIClientService->open();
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
                        "autodialer_id" => [
                            new Assert\Required(),
                            new Assert\Positive()
                        ],
                        "user_ids" => [
                            new Assert\Type("array")
                        ]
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
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     * @throws \App\Exception\Http\NotFoundException
     * @throws \Doctrine\ORM\Query\QueryException
     * @throws \App\Exception\Http\ForbiddenException
     * @throws \PHPAMI\Client\PHPAMIClientException
     */
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $autodialer = $this->getRepository(Entity\Autodialer::class)
            ->find($input->getParameter("autodialer_id"));

        if (!$autodialer instanceof Entity\Autodialer) {
            throw new Http\NotFoundException("Autodialer not found");
        }

        if ($autodialer->getStatus() === AutodialerProcessStatusType::PROCESS) {
            throw new Http\ForbiddenException("Запрещено исключать участников если автодозвон активен!");
        }

        $iterator = $this->getEntityManager()->getRepository(Entity\AutodialerOperator::class)
            ->toIterable(Criteria::create()
                ->where(Criteria::expr()
                    ->in("user", $input->getParameter("user_ids"))));

        while ($iterator->valid()) {
            /** @var \App\Entity\AutodialerOperator $operator */
            $operator = $iterator->current();
            $operator->setExcluded(true);

            $this->getEntityManager()
                ->persist(
                    new Entity\AutodialerJournal(
                        $autodialer, $this->getUser(),
                        sprintf("Пользователь \"%s\" исключён", $operator->getUser()->getFullName())
                    )
                );

            $this->removeFromQueue(
                queue: $autodialer->getQueueName(),
                interface: sprintf("PJSIP/%s", $operator->getNumber())
            );
            $iterator->next();
        }

        $this->getEntityManager()->flush();
    }

    /**
     * @param string $queue
     * @param string $interface
     *
     * @return void
     * @throws \PHPAMI\Client\PHPAMIClientException
     */
    private function removeFromQueue(string $queue, string $interface)
    {
        $this->phpAMIClientService->send(new Action\ActionMessage(
            Action: "QueueRemove",
            Queue: $queue,
            Interface: $interface
        ));
    }
}