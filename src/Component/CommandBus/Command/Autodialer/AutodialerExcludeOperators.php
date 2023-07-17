<?php

namespace App\Component\CommandBus\Command\Autodialer;

use App\Component\CommandBus;
use App\Entity;
use App\Exception\Http;
use App\Service\PHPAMIClientService;
use Doctrine\Common\Collections\Criteria;
use PHPAMI\Action;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Исключает оператора автодозвона.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerExcludeOperators extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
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

        $iterator = $this->getEntityManager()->getRepository(Entity\AutodialerOperator::class)
            ->toIterable(Criteria::create()
                ->where(Criteria::expr()
                    ->in('user', $input->getParameter('user_ids'))));

        while ($iterator->valid()) {
            /** @var \App\Entity\AutodialerOperator $operator */
            $operator = $iterator->current();
            $operator->setExcluded(true);

            $this->getEntityManager()
                ->persist(
                    new Entity\AutodialerJournal(
                        $autodialer,
                        $this->getUser(),
                        sprintf('Пользователь "%s" исключён', $operator->getUser()->getFullName())
                    )
                );

            $this->removeFromQueue(
                queue: $autodialer->getQueueName(),
                interface: sprintf('PJSIP/%s', $operator->getNumber())
            );
            $iterator->next();
        }

        $this->getEntityManager()->flush();
    }

    /**
     * @return void
     *
     * @throws \PHPAMI\Client\PHPAMIClientException
     */
    private function removeFromQueue(string $queue, string $interface)
    {
        $this->phpAMIClientService->send(new Action\ActionMessage(
            Action: 'QueueRemove',
            Queue: $queue,
            Interface: $interface
        ));
    }
}
