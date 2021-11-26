<?php

namespace Src\Component\Autodialer\Worker;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Src\Component\Autodialer\AbstractCommand;
use Src\DBAL\UserModeType;
use Src\Entity as Entity;
use Src\Service\SSENotification;
use Symfony\Component\{Console\Input\InputInterface,
    Console\Input\InputOption,
    Console\Output\OutputInterface,
    HttpKernel\KernelInterface,
    Lock\LockFactory,
    Lock\LockInterface,
    Lock\Store\SemaphoreStore};

/**
 *
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerComputeOnline extends AbstractCommand
{
    private EntityManagerInterface $entityManager;
    private SSENotification $SSENotification;
    private LockInterface $lock;
    private string $projectDir;

    /**
     * @param \Doctrine\Persistence\ManagerRegistry         $managerRegistry
     * @param \Doctrine\ORM\EntityManagerInterface          $entityManager
     * @param \Src\Service\SSENotification                  $SSENotification
     * @param \Symfony\Component\HttpKernel\KernelInterface $kernel
     */
    public function __construct(
        ManagerRegistry        $managerRegistry,
        EntityManagerInterface $entityManager,
        SSENotification        $SSENotification,
        KernelInterface        $kernel
    )
    {
        parent::__construct();

        $this->managerRegistry = $managerRegistry;
        $this->entityManager = $entityManager;
        $this->SSENotification = $SSENotification;
        $this->projectDir = $kernel->getProjectDir();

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

        // Каждые [interval] минут
        $this->setTimeout($input->getOption("interval") * 60);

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
    protected function startIteration(InputInterface $input, OutputInterface $output): void
    {
        // Проверяю соединение с базой данных.
        $this->pingConnection($this->entityManager);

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
        $this->entityManager->flush();
        $this->entityManager->clear();

        $this->SSENotification->emitAdministration("autodialer-stats-change");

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
        $paramsIterator = $this->getParamsIterator();

        while ($paramsIterator->valid()) {
            /** @var Entity\AutodialerParams $autodialer */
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
        return $this->entityManager->getRepository(Entity\AutodialerParams::class)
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
     * @param \Src\Entity\AutodialerParams $autodialer
     *
     * @return void
     */
    private function computeOnline(Entity\AutodialerParams $autodialer): void
    {
        $statsOnline = new Entity\AutodialerStatsOnline($autodialer, $this->getCountOnline($autodialer));
        $this->entityManager->persist($statsOnline);
    }

    /**
     * @param \Src\Entity\AutodialerParams $autodialer
     *
     * @return int
     */
    private function getCountOnline(Entity\AutodialerParams $autodialer): int
    {
        return $this->entityManager->getRepository(Entity\User::class)
            ->count([
                "project" => $autodialer->getProject(),
                "mode" => UserModeType::INCOMING_AUTODIALER
            ]);
    }
}