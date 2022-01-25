<?php


namespace App\MessageHandler;


use App\Entity as Entity;
use Doctrine\Common\Collections\Criteria;
use Doctrine\ORM\EntityManagerInterface;
use libphonenumber\NumberParseException;
use App\Classes\Helper;
use App\Exception\Http\BadRequestException;
use App\Message\SetTimeZoneContact;
use App\Service\TimeZoneByPhone;
use Symfony\Component\Messenger\Handler\MessageHandlerInterface;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Class SetTimeZoneContactHandler
 *
 * @package App\MessageHandler
 */
class SetTimeZoneContactHandler implements MessageHandlerInterface
{
    private EntityManagerInterface $entityManager;
    private MessageBusInterface $messageBus;
    private TimeZoneByPhone $timeZoneByPhone;

    /**
     * @param EntityManagerInterface $entityManager
     * @param MessageBusInterface    $messageBus
     * @param TimeZoneByPhone        $timeZoneByPhone
     */
    public function __construct(
        EntityManagerInterface $entityManager,
        MessageBusInterface $messageBus,
        TimeZoneByPhone $timeZoneByPhone
    )
    {
        $this->entityManager = $entityManager;
        $this->messageBus = $messageBus;
        $this->timeZoneByPhone = $timeZoneByPhone;
    }

    /**
     * @param SetTimeZoneContact $message
     *
     * @throws BadRequestException
     */
    public function __invoke(SetTimeZoneContact $message)
    {
        $this->setTimeZone();
    }


    /**
     * @throws BadRequestException
     */
    private function setTimeZone()
    {
        $contactIterator = $this->getContactIterator();

        $batchSize = 20;
        $i = 1;
        $collector = [];
        while ($contactIterator->valid()) {

            /** @var \App\Entity\Contact $contact */
            $contact = $contactIterator->current();
            $collector[] = $contact;

            $phoneNumber = null;
            $phoneFirst = $contact->getContactDetails()
                ->matching(Criteria::create()
                    ->andWhere(Criteria::expr()->eq("type", "phone")))
            ->first();


            // TODO: Сделать проверки
            if (!$phoneFirst instanceof Entity\ContactDetails) {
                return null;
            }

            $phoneNumber = $phoneFirst->getValue();

            try {
                if ($phoneNumber) {
                    $contact->setTimeZone($this->timeZoneByPhone->getTimeZoneByPhone($phoneNumber));
                    // Устанавливаем utc_offset
                    $contact->setUtcOffset(Helper::getUtcOffset($this->timeZoneByPhone->getTimeZoneByPhone($phoneNumber)));
                }
            } catch (NumberParseException $e) {
                throw new BadRequestException($e->getMessage());
            }

            if ((++$i % $batchSize) === 0) {
                $this->entityManager->flush();
                $this->entityManager->clear();
                foreach ($collector as $key => $item) {
                    unset($collector[$key]);
                }
            }

            $contactIterator->next();
        }
        $this->entityManager->flush();
        $this->entityManager->clear();
    }

    /**
     * @return iterable
     */
    private function getContactIterator(): iterable
    {
        return $this->entityManager->createQueryBuilder()
            ->select("c")
            ->from(Entity\Contact::class, "c")
            ->where("c.timezone IS NULL")
            ->getQuery()
            ->toIterable();
    }
}
