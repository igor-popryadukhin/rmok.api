<?php

namespace App\Component\Autodialer\Command;

use App\Component\Autodialer\DBAL\CallStateProgressType;
use App\Entity as Entity;
use Doctrine\Common\Collections\Criteria;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\{Console\Command\Command,
    Console\Input\InputInterface,
    Console\Input\InputOption,
    Console\Output\OutputInterface};

/**
 * Независимый процесс обзвона.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerCalculation extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager
    )
    {
        parent::__construct();
    }

    /**
     * @return void
     */
    protected function configure()
    {
        $this->setName("autodialer:calculation")
            ->addArgument("id", InputOption::VALUE_REQUIRED, "Идентификатор параметра автодозвона")
            ->setDescription("Вычисляет статистику")
            ->setHidden(true);
    }


    /**
     * Execute будет вызываться в бесконечном цикле.
     *
     * @param \Symfony\Component\Console\Input\InputInterface   $input
     * @param \Symfony\Component\Console\Output\OutputInterface $output
     *
     * @return int
     * @throws \PHPAMI\Client\PHPAMIClientException
     * @throws \Exception
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $autodialer = $this->entityManager->getRepository(Entity\Autodialer::class)
            ->find($input->getArgument("id"));

        if (!$autodialer instanceof Entity\Autodialer) {
            throw new \Exception("Autodialer not found");
        }

        $this->calculate($autodialer);

        $this->entityManager->flush();

        return 0;
    }

    /**
     * @param \App\Entity\Autodialer $autodialer
     *
     * @return void
     */
    private function calculate(Entity\Autodialer $autodialer)
    {
        $this->recalculationCalls($autodialer);
        $this->recalculationOfThePercentageOfCompleted($autodialer);
    }

    /**
     * Перерасчёт процента завершённых
     * @param \App\Entity\Autodialer $autodialer
     *
     * @return void
     */
    private function recalculationOfThePercentageOfCompleted (Entity\Autodialer $autodialer)
    {
        // Перерасчёт процента завершённых
        $numberOfComplete = $autodialer->getCalls()
            ->matching(Criteria::create()
                ->andWhere(Criteria::expr()->eq("progress", CallStateProgressType::COMPLETE))
            )->count();

        $numberOfCalls = $autodialer->getCalls()->count();

        if ($numberOfCalls > 0) {
            $autodialer
                ->setCompletedCasesPercentage(($numberOfComplete / $numberOfCalls) * 100);
        }
    }

    /**
     * Перерасчёт количества контактов в автодозвоне
     *
     * @param \App\Entity\Autodialer $autodialer
     *
     * @return void
     */
    private function recalculationCalls (Entity\Autodialer $autodialer)
    {
        $autodialer->setContactsCount($autodialer->getCalls()->count());
    }
}