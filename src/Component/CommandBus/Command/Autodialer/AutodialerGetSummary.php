<?php

namespace App\Component\CommandBus\Command\Autodialer;

use App\Component\Autodialer\DBAL\CallStateProgressType;
use App\Component\CommandBus;
use App\Entity;
use App\Exception\Http\NotFoundException;
use Doctrine\Common\Collections\Criteria;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerGetSummary extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    private array $summary = [];

    /**
     * @param \App\Component\CommandBus\Input\InputInterface $input
     *
     * @return void
     *
     * @throws \App\Exception\Http\BadRequestException
     */
    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    'fields' => [
                        'id' => [
                            new Assert\Required(),
                            new Assert\Positive(),
                        ],
                    ],
                ])
            );
    }

    /**
     * @param \App\Component\CommandBus\Input\InputInterface   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     *
     * @return void
     *
     * @throws \App\Exception\Http\NotFoundException
     */
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $autodialer = $this->getRepository(Entity\Autodialer::class)
            ->find($input->getParameter('id'));

        if (!$autodialer instanceof Entity\Autodialer) {
            throw new NotFoundException('Autodialer not found');
        }

        $this->summary[] = [
            'icon' => 'mdi-contacts-outline',
            'title' => 'Всего контактов',
            'color' => '#4caf50',
            'value' => $autodialer->getCalls()->count(),
        ];

        $this->summary[] = [
            'icon' => 'mdi-chart-arc',
            'title' => 'Совершено вызовов',
            'color' => '#4caf50',
            'value' => $autodialer->getCallCount(),
        ];

        $operatorsCount = $autodialer->getOperators()
            ->matching(Criteria::create()
            ->andWhere(Criteria::expr()->eq('excluded', false)))
            ->count();
        $operatorsOnline = $this->getRepository(Entity\AutodialerOperator::class)
            ->onlineCount($autodialer->getId());

        $this->summary[] = [
            'icon' => 'mdi-account-tie',
            'title' => 'Операторы',
            'color' => '#4caf50',
            'value' => "$operatorsCount / $operatorsOnline",
        ];

        // Перерасчёт процента завершённых
        $numberOfComplete = $autodialer->getCalls()
            ->matching(
                Criteria::create()
                ->andWhere(Criteria::expr()->eq('progress', CallStateProgressType::COMPLETE))
            )->count();

        $autodialer->setCompletedCasesPercentage(($numberOfComplete / $autodialer->getCalls()->count()) * 100);

        $this->summary[] = [
            'icon' => 'mdi-percent-outline',
            'title' => 'Завершено',
            'color' => '#4caf50',
            'value' => $autodialer->getCompletedCasesPercentage(),
        ];

        $this->summaryCalled($autodialer->getId());

        $this->getEntityManager()->flush();

        $output->write($this->summary);
    }

    private function summaryCalled(int $autodialer_id)
    {
        $count = $this->getEntityManager()
            ->getConnection()
            ->executeQuery(
                <<<SQL
                SELECT 
                    COUNT(*) 
                FROM autodialers_calls 
                WHERE autodialer_id = :autodialer_id 
                  AND last_external_status = 5 
                  AND last_internal_status = 5 
SQL,
                [
                    'autodialer_id' => $autodialer_id,
                ]
            )->fetchOne();

        $this->summary[] = [
            'icon' => 'mdi-chart-donut',
            'title' => 'Дозвонились',
            'color' => '#4caf50',
            'value' => "$count (0%)",
        ];
    }

    private function getCalled(int $autodialer_id)
    {
        $count = $this->getEntityManager()
            ->getConnection()
            ->executeQuery(
                <<<SQL
                SELECT 
                    COUNT(*) 
                FROM autodialers_calls 
                WHERE autodialer_id = :autodialer_id 
                  AND last_external_status = 5 
                  AND last_internal_status = 5 
SQL,
                [
                    'autodialer_id' => $autodialer_id,
                ]
            )->fetchOne();
    }
}
