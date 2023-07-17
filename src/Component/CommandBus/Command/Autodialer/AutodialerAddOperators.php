<?php

namespace App\Component\CommandBus\Command\Autodialer;

use App\Component\CommandBus;
use App\Entity;
use App\Entity\User;
use App\Exception\Http;
use App\Service\PHPAMIClientService;
use Doctrine\Common\Collections\Criteria;
use PHPAMI\Action;
use PHPAMI\Client\PHPAMIClientException;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Добавляет операторов в автодозвон.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerAddOperators extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    public function __construct(private PHPAMIClientService $phpAMIClientService)
    {
        $this->phpAMIClientService->open();
    }

    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    'fields' => [
                        'autodialer_id' => [
                            new Assert\Required(),
                            new Assert\Positive(),
                        ],
                        'user_ids' => [
                            new Assert\Required(),
                            new Assert\Type('array'),
                        ],
                    ],
                ])
            );
    }

    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $autodialer = $this->getRepository(Entity\Autodialer::class)
            ->find($input->getParameter('autodialer_id'));

        if (!$autodialer instanceof Entity\Autodialer) {
            throw new Http\NotFoundException('Autodialer not found');
        }

        $autodialerOperatorRepository = $this->getEntityManager()->getRepository(Entity\AutodialerOperator::class);

        $iterator = $this->getEntityManager()->getRepository(User::class)
            ->toIterable(Criteria::create()
                ->where(Criteria::expr()
                    ->in('id', $input->getParameter('user_ids'))));

        while ($iterator->valid()) {
            /** @var User $user */
            $user = $iterator->current();

            if ($user->getPbxConfig() instanceof Entity\UserPBXConfig) {
                $this->addToQueue(
                    queue: $autodialer->getQueueName(),
                    interface: sprintf('PJSIP/%s', $user->getPbxConfig()->getLogin()),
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
                        $autodialer,
                        $this->getUser(),
                        sprintf('Добавлен пользователь "%s"', $user->getFullName())
                    )
                );

            $iterator->next();
        }

        $this->getEntityManager()->flush();
    }

    /**
     * Добавляет агента в очередь.
     *
     * @return void
     *
     * @throws PHPAMIClientException
     */
    private function addToQueue(string $queue, string $interface, string $memberName, int $penalty = 1, bool $paused = false)
    {
        $this->phpAMIClientService->send(new Action\ActionMessage(
            Action: 'QueueAdd',
            Queue: $queue,
            Interface: $interface,
            MemberName: $memberName,
            Penalty: $penalty,
            Paused: $paused ? 'on' : 'off'
        ));
    }
}
