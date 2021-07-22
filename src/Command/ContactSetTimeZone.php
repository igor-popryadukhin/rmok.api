<?php


namespace Src\Command;

ini_set('memory_limit', '-1');

use Doctrine\ORM\EntityManagerInterface;
use libphonenumber\NumberParseException;
use Src\Entity\Contact;
use Src\Entity\ContactPhone;
use Src\Service\TimeZoneByPhone;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class ContactSetTimeZone extends Command
{
    private EntityManagerInterface $entityManager;

    private TimeZoneByPhone $timeZoneByPhone;

    private $phoneNumber = null;

    /**
     * MakeUser constructor.
     *
     * @param EntityManagerInterface $entityManager
     * @param TimeZoneByPhone        $timeZoneByPhone
     */
    public function __construct(EntityManagerInterface $entityManager, TimeZoneByPhone $timeZoneByPhone)
    {
        parent::__construct();
        $this->entityManager = $entityManager;
        $this->timeZoneByPhone = $timeZoneByPhone;
    }

    protected function configure()
    {
        $this
            ->setName("app:contact:timezone")
            ->setDescription("Заполнить поле timezone у контактов на основе номера телефона по умолчанию")
            ->setHelp("Эта команда позволит вам заполнить поле timezone у контактов на основе номера телефона по умолчанию");
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        // Чистим консоль
        $output->write(sprintf("\033\143"));

        $contacts = $this->entityManager
            ->createQueryBuilder()
            ->select("c")
            ->from(Contact::class, "c")
            ->where("c.timezone IS NULL")
            ->getQuery()
            ->toIterable();

        $contactCount = $this->entityManager
            ->createQueryBuilder()
            ->select("count(c.id)")
            ->from(Contact::class, "c")
            ->where("c.timezone IS NULL")
            ->getQuery()
            ->getSingleScalarResult();

        $progressBar = new ProgressBar($output, $contactCount);
        $progressBar->setBarCharacter('<comment>▉</comment>');
        $progressBar->setEmptyBarCharacter('░');
        $progressBar->setProgressCharacter('▉');
        $progressBar->setBarWidth($contactCount);
        $progressBar->start();

        foreach ($contacts as $row) {

            $phoneFirst = $row->getPhones()->first();
            if ($phoneFirst instanceof ContactPhone) {
                $this->phoneNumber = $phoneFirst->getRaw();
            }

            try {
                $row->setTimeZone($this->timeZoneByPhone->getTimeZoneByPhone($this->phoneNumber));
            } catch (NumberParseException $e) {
                $output->writeln([
                    sprintf("  <error>Ошибка: %s </error>", $e->getMessage()),
                ]);
            }

            $progressBar->advance();
        }

        $this->entityManager->flush();

        return 0;
    }
}
