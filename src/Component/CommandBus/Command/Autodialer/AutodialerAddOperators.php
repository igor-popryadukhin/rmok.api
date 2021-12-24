<?php

namespace App\Component\CommandBus\Command\Autodialer;

use App\Component\CommandBus as CommandBus;
use App\Entity as Entity;
use App\Exception\Http as Http;
use App\Service\PHPAMIClientService;
use Doctrine\Common\Collections\Criteria;
use PHPAMI\Action as Action;
use Symfony\Component\{Validator\Constraints as Assert};

/**
 * Добавляет операторов в автодозвон
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerAddOperators extends CommandBus\AbstractCommand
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
                            new Assert\Required(),
                            new Assert\Type("array")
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
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     * @throws \App\Exception\Http\NotFoundException
     */
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $autodialer = $this->getRepository(Entity\Autodialer::class)
            ->find($input->getParameter("autodialer_id"));

        if (!$autodialer instanceof Entity\Autodialer) {
            throw new Http\NotFoundException("Autodialer not found");
        }

        $autodialerOperatorRepository = $this->getEntityManager()->getRepository(Entity\AutodialerOperator::class);

        $iterator = $this->getEntityManager()->getRepository(Entity\User::class)
            ->toIterable(Criteria::create()
                ->where(Criteria::expr()
                    ->in("id", $input->getParameter("user_ids"))));

        while ($iterator->valid()) {
            /** @var \App\Entity\User $user */
            $user = $iterator->current();

            if ($user->getPbxConfig() instanceof Entity\UserPBXConfig) {
                $this->addToQueue(
                    queue: $autodialer->getQueueName(),
                    interface: sprintf("PJSIP/%s", $user->getPbxConfig()->getLogin()),
                    memberName: $user->getLogin()
                );
            }

            $autodialerOperatorRepository
                ->insert(
                    autodialer_id: $autodialer->getId(),
                    user_id: $user->getId()
                );

            $this->getEntityManager()
                ->persist(
                    new Entity\AutodialerJournal(
                        $autodialer, $this->getUser(),
                        sprintf("Добавлен пользователь \"%s\"", $user->getFullName())
                    )
                );

            $iterator->next();
        }

        $this->getEntityManager()->flush();
    }

    /**
     * Добавляет агента в очередь.
     *
     * @param string $queue
     * @param string $interface
     * @param string $memberName
     * @param int    $penalty
     * @param bool   $paused
     *
     * @return void
     * @throws \PHPAMI\Client\PHPAMIClientException
     */
    private function addToQueue(string $queue, string $interface, string $memberName, int $penalty = 1, bool $paused = false)
    {
        $this->phpAMIClientService->send(new Action\ActionMessage(
            Action: "QueueAdd",
            Queue: $queue,
            Interface: $interface,
            MemberName: $memberName,
            Penalty: $penalty,
            Paused: $paused ? "on" : "off"
        ));
    }
}