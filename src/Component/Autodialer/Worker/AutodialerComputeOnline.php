<?php

namespace App\Component\Autodialer\Worker;

use App\Component\Autodialer\AbstractDaemonCommand;
use App\DBAL\UserModeType;
use App\Entity as Entity;
use App\Service\SSEPublisherService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\{Console\Input\InputInterface,
    Console\Input\InputOption,
    Console\Output\OutputInterface,
    Lock\LockFactory,
    Lock\LockInterface,
    Lock\Store\SemaphoreStore};

/**
 *
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerComputeOnline extends AbstractDaemonCommand
{

    private LockInterface $lock;
    private float $lastTimeExecute;

    /**
     * @param \Doctrine\ORM\EntityManagerInterface $entityManager
     * @param \App\Service\SSEPublisherService     $SSEPublisher
     */
    public function __construct(
        private EntityManagerInterface $entityManager,
        private SSEPublisherService    $SSEPublisher
    )
    {
        parent::__construct();

        $this->lock = $this->createLock("745d66ad-74a8-4242-bfd5-e2a7e5b6f148");
    }


    /**
     * @return void
     */
    protected function configure()
    {
        $this->setName("autodialer:compute-online")
            ->setDescription("Запускает службу учёта онлайн")
            ->addOption(
                "interval",
                "i",
                InputOption::VALUE_OPTIONAL,
                "Интервал времени между измерениями показателя онлайн (мин)",
                10
            )->setHidden(false);
    }

    /**
     * @param \Symfony\Component\Console\Input\InputInterface   $input
     * @param \Symfony\Component\Console\Output\OutputInterface $output
     *
     * @return void
     */
    protected function starting(InputInterface $input, OutputInterface $output): void
    {
        if (!$this->lock->acquire()) {
            // Завершить дальнейшее выполнение.
            $output->writeln("Процесс уже запущен!");
            exit;
        }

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
        if ($this->lock->isAcquired()) {
            // Освободить блокировку.
            $this->lock->release();
        }
        parent::finalize($input, $output);
    }

    /**
     * @param \Symfony\Component\Console\Input\InputInterface   $input
     * @param \Symfony\Component\Console\Output\OutputInterface $output
     *
     * @return void
     */
    protected function finishIteration(InputInterface $input, OutputInterface $output): void
    {
        $this->entityManager->flush();
        $this->entityManager->clear();

        $this->SSEPublisher->emitAdministration("autodialer-stats-change");

        parent::finishIteration($input, $output);
    }

    /**
     * Execute будет вызываться в бесконечном цикле.
     *
     * @param \Symfony\Component\Console\Input\InputInterface   $input
     * @param \Symfony\Component\Console\Output\OutputInterface $output
     *
     * @return int
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!(time() > $this->lastTimeExecute + $input->getOption("interval") * 60)) {
            return 0;
        }
        $this->lastTimeExecute = time();

        $this->pingConnection($this->entityManager);

        $paramsIterator = $this->getParamsIterator();

        while ($paramsIterator->valid()) {
            /** @var Entity\Autodialer $autodialer */
            $autodialer = $paramsIterator->current();

            // Вычисляет статистику онлайн
            $this->computeOnline($autodialer);

            $paramsIterator->next();
        }

        unset($paramsIterator);

        return 0;
    }

    /**
     * @return iterable
     */
    private function getParamsIterator(): iterable
    {
        return $this->entityManager->getRepository(Entity\Autodialer::class)
            ->toIterable(status: "process");
    }

    /**
     * @param string     $resource
     * @param float|null $ttl
     * @param bool       $autoRelease
     *
     * @return \Symfony\Component\Lock\LockInterface
     */
    private function createLock(string $resource, ?float $ttl = 300.0, bool $autoRelease = true): LockInterface
    {
        $store = new SemaphoreStore();
        return (new LockFactory($store))->createLock($resource, $ttl, $autoRelease);
    }

    /**
     * @param \App\Entity\Autodialer $autodialer
     *
     * @return void
     */
    private function computeOnline(Entity\Autodialer $autodialer): void
    {
        $statsOnline = new Entity\AutodialerStatsOnline($autodialer, $this->getCountOnline($autodialer));
        $this->entityManager->persist($statsOnline);
    }

    /**
     * @param \App\Entity\Autodialer $autodialer
     *
     * @return int
     */
    private function getCountOnline(Entity\Autodialer $autodialer): int
    {
        return $this->entityManager->getRepository(Entity\User::class)
            ->count([
                "project" => $autodialer->getProject(),
                "mode" => UserModeType::INCOMING_AUTODIALER
            ]);
    }
}