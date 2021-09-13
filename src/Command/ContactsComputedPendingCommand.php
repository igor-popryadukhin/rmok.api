<?php


namespace Src\Command;

use Doctrine\Common\Collections\Criteria;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Exception;
use Src\Entity as Entity;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Class ContactsComputedPendingCommand
 *
 * @package Src\Command
 */
class ContactsComputedPendingCommand extends Command
{
    private EntityManagerInterface $entityManager;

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
            ->setName("contacts:computed-pending")
            ->setDescription("")
            ->setHelp("Эта команда позволит вам подсчитать количество открытых задач");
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
        $query = $this->entityManager
            ->createQueryBuilder()
            ->select("c")
            ->from(Entity\Contact::class, "c")
            ->getQuery();

        $paginator = new Paginator($query);

        $batchSize = 100; // Количество итераций для фиксации.
        $i = 0;
        $entities = []; // Для освобождения памяти.

        $progressBar = new ProgressBar($output, $paginator->count());
        $progressBar->setBarCharacter('<comment>▉</comment>');
        $progressBar->setEmptyBarCharacter('░');
        $progressBar->setProgressCharacter('▉');
        $progressBar->setBarWidth($paginator->count());
        $progressBar->start();

        // Все открытые задачи.
        $criteria = Criteria::create()
            ->andWhere(Criteria::expr()->eq("state", "pending"));

        $iterable = $paginator->getQuery()->toIterable();
        while ($iterable->valid()) {
            /** @var \Src\Entity\Contact $contact */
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
            $progressBar->advance();
        }

        $this->entityManager->flush();

        return 0;
    }
}
