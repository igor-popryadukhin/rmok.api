<?php


namespace App\Command;

use App\Entity as Entity;
use Doctrine\Common\Collections\Criteria;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Exception;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Class ContactsComputedPendingCommand
 *
 * @package App\Command
 */
class ContactsComputedPendingCommand extends Command
{
    private EntityManagerInterface $entityManager;
    private ProgressBar $progressBar;

    /**
     * MakeUser constructor.
     *
     * @param EntityManagerInterface $entityManager
     */
    public function __construct(EntityManagerInterface $entityManager)
    {
        parent::__construct();
        $this->entityManager = $entityManager;
    }

    /**
     *
     */
    protected function configure()
    {
        $this
            ->setName("app:contacts:compute-tasks-pending")
            ->addOption("no-progress", null, InputOption::VALUE_NONE, "Скрыть индикатор выполнения.")
            ->setDescription("Вычислить количество открытых задач для каждого контакта.")
            ->setHelp("Эта команда позволит вам подсчитать количество открытых задач.");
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
        $query = $this->entityManager
            ->createQueryBuilder()
            ->select("c")
            ->from(Entity\Contact::class, "c")
            ->getQuery();

        $paginator = new Paginator($query);

        $batchSize = 100; // Количество итераций для фиксации.
        $i = 0;
        $entities = []; // Для освобождения памяти.

        if (!$input->getOption("no-progress")) {
            $this->initializeProgressBar($output, $paginator->count());
        }

        // Все открытые задачи.
        $criteria = Criteria::create()
            ->andWhere(Criteria::expr()->eq("state", "pending"));

        $iterable = $paginator->getQuery()->toIterable();
        while ($iterable->valid()) {
            if (!$input->getOption("no-progress")) {
                $this->progressBar->advance();
            }

            /** @var \App\Entity\Contact $contact */
            $contact = $iterable->current();
            $entities[] = $contact;

            $contact->setTasksPendingCount($contact->getTasks()->matching($criteria)->count());

            if ((++$i % $batchSize) === 0) {
                $this->entityManager->flush(); // Фиксирую изменения.
                $this->entityManager->clear();

                // Уничтожаю обработанные объекты.
                foreach ($entities as $key => $contact) {
                    unset($entities[$key]);
                }
            }

            $iterable->next();
        }

        $this->entityManager->flush();

        return 0;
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
