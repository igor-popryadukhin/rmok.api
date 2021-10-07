<?php


namespace Src\Command;

use DateInterval;
use DatePeriod;
use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Exception;
use Src\Entity as Entity;
use Src\Service\QueueStrategyCompute;
use Src\Service\SSENotification;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Class ContactsComputedPendingCommand
 *
 * @package Src\Command
 */
class ContactsComputeStrategyCommand extends Command
{
    private EntityManagerInterface $entityManager;
    private QueueStrategyCompute $queueStrategyCompute;
    private InputInterface $input;
    private ProgressBar $progressBar;
    private SSENotification $SSENotification;

    /**
     * ContactsComputeStrategyCommand constructor.
     *
     * @param EntityManagerInterface            $entityManager
     * @param \Src\Service\QueueStrategyCompute $queueStrategyCompute
     * @param \Src\Service\SSENotification      $SSENotification
     */
    public function __construct(
        EntityManagerInterface $entityManager,
        QueueStrategyCompute   $queueStrategyCompute,
        SSENotification        $SSENotification
    )
    {
        parent::__construct();
        $this->entityManager = $entityManager;
        $this->queueStrategyCompute = $queueStrategyCompute;
        $this->SSENotification = $SSENotification;
    }

    /**
     *
     */
    protected function configure()
    {
        $this
            ->setName("app:contacts:compute-queue")
            ->addOption("project", "p", InputOption::VALUE_OPTIONAL, "Название проекта.")
            ->addOption("owner-id", null, InputOption::VALUE_OPTIONAL, "ИД владельца контакта.")
            ->addOption("owner-login", null, InputOption::VALUE_OPTIONAL, "Логин владельца контакта.")
            ->addOption("after", null, InputOption::VALUE_OPTIONAL, "", "30 minute")
            ->addOption("no-progress", null, InputOption::VALUE_NONE, "Скрыть индикатор выполнения.")
            ->addOption(
                "from",
                null,
                InputOption::VALUE_OPTIONAL,
                "Диапазон выборки контактов.",
                "3 months"
            )
            ->setDescription("Вычислить вес контактов.")
            ->setHelp("Эта команда позволит вычислить вес всех контактов.");
    }

    /**
     * @param InputInterface  $input
     * @param OutputInterface $output
     *
     * @return int
     * @throws Exception
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        ini_set('memory_limit', '-1');
        $this->input = $input;

        $start = new DateTime();
        $start->sub(DateInterval::createFromDateString($input->getOption("from")));
        $end = new DateTime();

        $period = new DatePeriod($start, new DateInterval('P1D'), $end);

        $paginator = $this->getContacts($period);
        $queueLastComputed = new DateTime();
        $batchSize = 500; // Количество итераций для фиксации.
        $i = 0;
        $contactIterator = $paginator->getQuery()->toIterable();
        $entities = [];

        if (!$input->getOption("no-progress")) {
            $this->initializeProgressBar($output, $paginator->count());
        }

        while ($contactIterator->valid()) {
            if (!$input->getOption("no-progress")) {
                $this->progressBar->advance();
            }

            /** @var \Src\Entity\Contact $contact */
            $contact = $contactIterator->current();
            $contact->setQueueLastComputed($queueLastComputed);

            $entities[] = $contact;

            // Вычисляю позицию в очереди...
            $this->queueStrategyCompute->compute($contact);

            if ((++$i % $batchSize) === 0) {
                $this->entityManager->flush(); // Фиксирую изменения.
                $this->entityManager->clear();

                // Уничтожаю обработанные объекты.
                foreach ($entities as $key => $contact) {
                    unset($entities[$key]);
                }

                gc_collect_cycles();
            }

            $contactIterator->next();
        }

        $this->entityManager->flush(); // Фиксирую изменения.
        $this->entityManager->clear();

        return 0;
    }

    /**
     *
     *
     * @param \DatePeriod $period
     *
     * @return \Doctrine\ORM\Tools\Pagination\Paginator
     * @throws \Exception
     */
    private function getContacts(DatePeriod $period): Paginator
    {
        $qb = $this->entityManager->createQueryBuilder();
        $qb = $qb
            ->select("c")
            ->from(Entity\Contact::class, "c");
//            ->andWhere($qb->expr()->between("c.created_at", ":created_at_start", ":created_at_end"))
//            ->setParameter("created_at_start", $period->getStartDate())
//            ->setParameter("created_at_end", $period->getEndDate());

        if ($this->input->getOption("after")) {
            $qb = $qb->andWhere("c.queue_last_computed < :queue_last_computed or c.queue_last_computed is null")
                ->setParameter("queue_last_computed", (new DateTime())->sub(DateInterval::createFromDateString($this->input->getOption("after"))));
        }

        if ($this->input->getOption("project")) {
            $project = $this->entityManager
                ->getRepository(Entity\Project::class)
                ->findOneBy([
                    "name" => $this->input->getOption("project")
                ]);

            if (!$project instanceof Entity\Project) {
                throw new Exception("Проект не найден!");
            }

            $qb = $qb->andWhere("c.project = :project_id")
                ->setParameter("project_id", $project->getId());

            unset($project);
        }

        if ($this->input->getOption("owner-login")) {
            $owner = $this->entityManager
                ->getRepository(Entity\User::class)
                ->findOneBy([
                    "login" => $this->input->getOption("owner-login")
                ]);

            if (!$owner instanceof Entity\User) {
                throw new Exception("Пользователь не найден!");
            }

            $qb = $qb->andWhere("c.owner = :owner_id")
                ->setParameter("owner_id", $owner->getId());

            unset($owner);
        }

        if ($this->input->getOption("owner-id")) {
            $owner = $this->entityManager
                ->getRepository(Entity\User::class)
                ->findOneBy([
                    "id" => $this->input->getOption("owner-id")
                ]);

            if (!$owner instanceof Entity\User) {
                throw new Exception("Пользователь не найден!");
            }

            $qb = $qb->andWhere("c.owner = :owner_id")
                ->setParameter("owner_id", $owner->getId());

            unset($owner);
        }

        return new Paginator($qb->getQuery());
    }

    private function initializeProgressBar(OutputInterface $output, int $count)
    {
        $this->progressBar = new ProgressBar($output, $count);
        $this->progressBar->setBarCharacter('█');
        $this->progressBar->setEmptyBarCharacter('░');
        $this->progressBar->setProgressCharacter('█');
        $this->progressBar->setBarWidth(28);
        $this->progressBar->start();
    }
}
