<?php


namespace App\Command;

use App\Entity\Contact;
use App\Entity\ContactPhone;
use App\Entity\PhoneNumbersPlan;
use App\Entity\TimeZone;
use App\Service\TimeZoneByPhone;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Exception;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class ContactSetupTimeZone extends Command
{
    private array $timezones = [];

    /**
     * MakeUser constructor.
     *
     * @param EntityManagerInterface $entityManager
     * @param TimeZoneByPhone        $timeZoneByPhone
     */
    public function __construct(
        private EntityManagerInterface $entityManager,
        private TimeZoneByPhone $timeZoneByPhone
    )
    {
        parent::__construct();
    }

    protected function configure()
    {
        $this
            ->setName("app:contacts:setup-timezone")
            ->addOption("force", "f", InputOption::VALUE_NONE)
            ->setDescription("Заполнить поле timezone и utc_offset у контактов на основе номера телефона по умолчанию")
            ->setHelp("Эта команда позволит вам заполнить поле timezone у контактов на основе номера телефона по умолчанию");
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        ini_set("memory_limit", "-1");

        $qb = $this->entityManager
            ->createQueryBuilder()
            ->select("c")
            ->from(Contact::class, "c");

        if (!$input->getOption("force")) {
            $qb = $qb->andWhere("c.timezone IS NULL");
        }

        $paginator = new Paginator($qb->getQuery());

        $contactIterator = $paginator->getQuery()->toIterable();

        $progressBar = new ProgressBar($output, $paginator->count());
        $progressBar->setBarCharacter('█');
        $progressBar->setEmptyBarCharacter('░');
        $progressBar->setProgressCharacter('█');
        $progressBar->setBarWidth($paginator->count());
        $progressBar->start();

        $batchSize = 500;
        $i = 0;

        while ($contactIterator->valid()) {
            /** @var Contact $contact */
            $contact = $contactIterator->current();

            $contactPhoneNumber = $contact->getPhones()->first();

            if ($contactPhoneNumber instanceof ContactPhone) {
                $ccc = $contactPhoneNumber->getCountryCallingCode();
                $raw = $contactPhoneNumber->getRaw();

                $number = str_replace("+$ccc", "" ,$raw);

                $plan = $this->entityManager
                    ->getRepository(PhoneNumbersPlan::class)
                    ->getTimeZoneByPhones($number);

                if ($plan instanceof PhoneNumbersPlan) {
                    $contact->setTimezone($plan->getTimezone());

                    // Заполняем поле utc_offset
                    try {
                        // $contact->setUtcOffset(Helper::getUtcOffset($plan->getTimezone()->getName()));
                    } catch (Exception $e) {
                        // Без шумно
                    }
                }
            }

            if ((++$i % $batchSize) === 0) {
                $this->entityManager->flush(); // Фиксирую изменения.
                $this->entityManager->clear();
                $this->timezones = [];

                gc_collect_cycles();
            }

            $contactIterator->next();
            $progressBar->advance();
        }

        $this->entityManager->flush();
        $this->entityManager->clear();

        return 0;
    }

    /**
     * @param string $name
     *
     * @return \App\Entity\TimeZone|null
     */
    private function getTimezoneByName(string $name): mixed
    {
        /** @var TimeZone $timezone */
        foreach ($this->timezones as $timezone) {
            if ($timezone->getName() === $name) {
                return $timezone;
            }
        }
        $timezone = $this->entityManager->getRepository(TimeZone::class)
            ->findOneBy(["name" => $name]);

        $this->timezones[] = $timezone;

        return $timezone;
    }
}
