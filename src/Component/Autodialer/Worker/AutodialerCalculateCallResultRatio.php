<?php

namespace App\Component\Autodialer\Worker;

use App\Component\Autodialer\AbstractDaemonCommand;
use App\Component\Autodialer\DBAL\ADReasonType;
use App\Entity\Autodialer;
use App\Entity\AutodialerCallResult;
use App\Entity\AutodialerCallResultRatio;
use App\Service\SSEPublisherService;
use Doctrine\Common\Collections\Criteria;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Symfony\Component\{Console\Input\InputInterface, Console\Input\InputOption, Console\Output\OutputInterface};

/**
 * Служба учёта соотношения количества результатов вызова.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerCalculateCallResultRatio extends AbstractDaemonCommand
{
    private float $lastTick = 0;

    /**
     * @param \Doctrine\ORM\EntityManagerInterface $entityManager
     * @param \App\Service\SSEPublisherService     $SSEPublisher
     */
    public function __construct(
        private EntityManagerInterface $entityManager,
        private SSEPublisherService $SSEPublisher
    )
    {
        parent::__construct();
    }


    /**
     * @return void
     */
    protected function configure()
    {
        $this
            ->setName("autodialer:calculation-calls-ratio")
            ->setDescription("Выполнит расчёт соотношения количества успешных и неуспешных звонков.")
            ->addArgument("id", InputOption::VALUE_REQUIRED, "Идентификатор параметра авто обзвона.")
            ->addOption("max", "m", InputOption::VALUE_OPTIONAL, "", 10)
            ->setHidden(true);
    }

    /**
     * @param \Symfony\Component\Console\Input\InputInterface   $input
     * @param \Symfony\Component\Console\Output\OutputInterface $output
     *
     * @return void
     */
    protected function starting(InputInterface $input, OutputInterface $output): void
    {
        $this->setTimeout(1);
        parent::starting($input, $output);
    }

    /**
     * @param \Symfony\Component\Console\Input\InputInterface   $input
     * @param \Symfony\Component\Console\Output\OutputInterface $output
     *
     * @return void
     */
    protected function finalize(InputInterface $input, OutputInterface $output): void
    {
        parent::finalize($input, $output);
    }

    /**
     * @param \Symfony\Component\Console\Input\InputInterface   $input
     * @param \Symfony\Component\Console\Output\OutputInterface $output
     *
     * @return void
     */
    protected function startIteration(InputInterface $input, OutputInterface $output): void
    {
        parent::startIteration($input, $output);
    }

    /**
     * @param \Symfony\Component\Console\Input\InputInterface   $input
     * @param \Symfony\Component\Console\Output\OutputInterface $output
     *
     * @return void
     */
    protected function finishIteration(InputInterface $input, OutputInterface $output): void
    {
        $this->entityManager->clear();
        parent::finishIteration($input, $output);
    }

    /**
     * Execute будет вызываться в бесконечном цикле.
     *
     * @param \Symfony\Component\Console\Input\InputInterface   $input
     * @param \Symfony\Component\Console\Output\OutputInterface $output
     *
     * @return int
     * @throws \Exception
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        // Каждые 60 секунд вычисление статистики
        if (!(time() > $this->lastTick + 60)) {
            return 0;
        }

        $this->lastTick = time();

        // Проверяю соединение с базой данных.
        $this->pingConnection($this->entityManager);

        $params = $this->entityManager->getRepository(Autodialer::class)
            ->find($input->getArgument("id"));

        if (!$params instanceof Autodialer) {
            throw new Exception("Params not found");
        }

        $criteria = Criteria::create()
            ->andWhere(Criteria::expr()->eq("ratio_calculated", false))
            ->andWhere(Criteria::expr()->eq("params", $params));

        $this->getLogger()->debug("Проверка наличия данных для вычисления...");
        $count = $this->entityManager
            ->getRepository(AutodialerCallResult::class)
            ->count([
                "ratio_calculated" => false,
                "params" => $params
            ]);

        if ($count < (int)$input->getOption("max")) {
            $this->getLogger()->debug("Недостаточно данных для вычисления.");
            return 0;
        }

        $iterator = $this->entityManager->getRepository(AutodialerCallResult::class)
            ->toIterable($criteria);

        $batchSize = (int)$input->getOption("max");
        $i = 1;
        $stats = [];
        $isCommit = false;

        /** @var AutodialerCallResult $item */
        foreach ($iterator as $item) {
            $stats[$item->getExternalStatus()] = ($stats[$item->getExternalStatus()] ?? 0) + 1;
            $item->setRatioCalculated(true);

            if (($i % $batchSize) === 0) {
                $this->getLogger()->debug("Фиксация статистических данных", $stats);
                $this->commitRatio($stats, $params);
                $stats = [];
                $this->entityManager->flush();
                $isCommit = true;
            }
            ++$i;
        }

        if ($isCommit) {
            $this->SSEPublisher->emitAdministration("autodialer-stats-call-ratio-change");
        }
        return 0;
    }

    /**
     * @param array                  $stats
     * @param \App\Entity\Autodialer $params
     *
     * @return void
     */
    private function commitRatio(array $stats, Autodialer $params)
    {
        $ratio = new AutodialerCallResultRatio($params);
        foreach ($stats as $name => $value) {
            if ($name == ADReasonType::AST_CONTROL_ANSWER) {
                $ratio->setNumberOfAnswer($value);
            } else if ($name == ADReasonType::AST_CONTROL_RINGING) {
                $ratio->setNumberOfRinging($value);
            } else if ($name == ADReasonType::AST_CONTROL_BUSY) {
                $ratio->setNumberOfBusy($value);
            } else if ($name == ADReasonType::AST_CONTROL_CONGESTION) {
                $ratio->setNumberOfCongestion($value);
            } else if ($name == ADReasonType::AST_CONTROL_HANGUP) {
                $ratio->setNumberOfHangup($value);
            }
        }

        $this->entityManager->persist($ratio);
    }
}