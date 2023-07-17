<?php

namespace App\Command;

use App\Entity;
use App\Service\TimeZoneByPhone;
use Doctrine\ORM\EntityManagerInterface;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class ContactSetupTimeZone extends Command
{
    /**
     * MakeUser constructor.
     *
     * @param TimeZoneByPhone $timeZoneByPhone
     */
    public function __construct(private EntityManagerInterface $entityManager)
    {
        parent::__construct();
    }

    protected function configure()
    {
        $this
            ->setName('app:contacts:setup-timezone')
            ->setDescription('Заполнить поле timezone у контактов на основе номера телефона по умолчанию')
            ->setHelp('Эта команда позволит вам заполнить поле timezone у контактов на основе номера телефона по умолчанию');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        ini_set('memory_limit', '-1');

        $contactsTotal = $this->getContactTotal();
        $contactsIterator = $this->getContactIterator();

        $progressBar = new ProgressBar($output, $contactsTotal);
        $progressBar->setBarCharacter('█');
        $progressBar->setEmptyBarCharacter('░');
        $progressBar->setProgressCharacter('█');
        $progressBar->setBarWidth($contactsTotal);
        $progressBar->start();

        $batchSize = 50;
        $i = 0;

        $this->entityManager->beginTransaction();

        while ($contactsIterator->valid()) {
            $contact = $contactsIterator->current();

            $phoneNumber = PhoneNumberUtil::getInstance()->parse($contact['number'], 'RU');

            if (PhoneNumberUtil::getInstance()->isValidNumber($phoneNumber)) {
                $countryCode = $phoneNumber->getCountryCode();
                $number = str_replace(
                    "+$countryCode",
                    '',
                    PhoneNumberUtil::getInstance()
                    ->format($phoneNumber, PhoneNumberFormat::E164)
                );

                $plan = $this->entityManager
                    ->getRepository(Entity\PhoneNumberResource::class)
                    ->getPlanByPhoneNumber($number);

                if (!is_null($plan) && $plan->getTimezone() instanceof Entity\TimeZone) {
                    $this->setTimeZone($contact['id'], $plan->getTimezone()->getId());
                }

                unset($plan);
            }

            if ((++$i % $batchSize) === 0) {
                $this->entityManager->getConnection()->commit();
                $this->entityManager->flush(); // Фиксирую изменения.
                $this->entityManager->clear();
                $this->entityManager->getConnection()->beginTransaction();
            }

            $contactsIterator->next();
            $progressBar->advance();
        }

        $this->entityManager->getConnection()->commit();
        $this->entityManager->flush();
        $this->entityManager->clear();

        return self::SUCCESS;
    }

    /**
     * @throws \Doctrine\DBAL\Exception
     */
    private function getContactIterator(): \Traversable
    {
        return $this->entityManager->getConnection()
            ->executeQuery(
                <<<SQL
                    SELECT 
                      c.id as id, 
                      cd.value AS `number`
                    FROM 
                      contacts c 
                      LEFT JOIN contacts_details cd ON cd.contact_id = c.id 
                    WHERE 
                      c.timezone_id IS NULL  AND cd.`type` = 1
SQL
            )
            ->iterateAssociative();
    }

    /**
     * @return false|mixed
     *
     * @throws \Doctrine\DBAL\Exception
     */
    private function getContactTotal()
    {
        return $this->entityManager->getConnection()
            ->executeQuery(
                <<<SQL
                    SELECT 
                      COUNT(*)
                    FROM 
                      contacts c 
                      LEFT JOIN contacts_details cd ON cd.contact_id = c.id 
                    WHERE 
                      c.timezone_id IS NULL  AND cd.`type` = 1
SQL
            )
            ->fetchOne();
    }

    /**
     * @throws \Doctrine\DBAL\Exception
     */
    private function setTimeZone(int $contactId, int $timezoneId)
    {
        $this->entityManager->getConnection()
            ->executeQuery(
                <<<SQL
                UPDATE 
                  contacts 
                SET 
                  timezone_id = :timezone_id 
                WHERE 
                  id = :id
                
SQL,
                [
                    'id' => $contactId,
                    'timezone_id' => $timezoneId,
                ]
            );
    }
}
