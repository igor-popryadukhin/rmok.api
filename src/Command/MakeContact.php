<?php


namespace App\Command;

use DateInterval;
use DateTime;
use DateTimeZone;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Faker as Faker;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;
use App\Entity as Entity;
use App\Service\QueueStrategyCompute;
use App\Service\SSEPublisherService;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * MakeContact
 *
 * @package App\Command
 */
class MakeContact extends Command
{
    private EntityManagerInterface $entityManager;
    private SSEPublisherService $SSEPublisher;
    private QueueStrategyCompute $queueStrategyCompute;

    /**
     * MakeContact constructor.
     *
     * @param EntityManagerInterface            $entityManager
     * @param \App\Service\SSEPublisherService  $SSEPublisher
     * @param \App\Service\QueueStrategyCompute $queueStrategyCompute
     */
    public function __construct(
        EntityManagerInterface $entityManager,
        SSEPublisherService    $SSEPublisher,
        QueueStrategyCompute   $queueStrategyCompute
    )
    {
        parent::__construct();
        $this->entityManager = $entityManager;
        $this->SSEPublisher = $SSEPublisher;
        $this->queueStrategyCompute = $queueStrategyCompute;
    }

    /**
     *
     */
    protected function configure()
    {
        $this
            ->setName("app:fixtures:contacts")
            ->setDescription("Создаёт новый фейковый номер телефона и добавляет его в контакт лист.")
            ->setHelp("");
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
        $faker = Faker\Factory::create("ru_RU");

        $contact = new Entity\Contact();
        $contact->setFirstName($faker->firstName);
        $contact->setLastName($faker->lastName);
        $contact->setCity($faker->city);
        $contact->setAddress($faker->address);

        $randomUser = $this->getRandomUser();
        $contact->setProject($randomUser->getProject());
        $contact->setOwner($randomUser);
        $contact->setOrganization($randomUser->getOrganization());

        $phoneNumberUtil = PhoneNumberUtil::getInstance();
        $pn = $phoneNumberUtil->parse($this->randomPhoneNumber(), "RU");

        $phoneNumber = new Entity\ContactPhone($contact);
        $phoneNumber->setRaw($phoneNumberUtil->format($pn, PhoneNumberFormat::E164));
        $phoneNumber->setInternational($phoneNumberUtil->format($pn, PhoneNumberFormat::INTERNATIONAL));
        $phoneNumber->setLabel("Персональный");
        $phoneNumber->setCountryCode("RU");
        $phoneNumber->setCountryCallingCode($pn->getCountryCode());

        $this->entityManager->persist($phoneNumber);

        $contact->getPhones()->add($phoneNumber);
        $contact->setDefaultPhone($phoneNumber);
        $contact->setTimezone(new DateTimeZone("Europe/Moscow"));

        $this->entityManager->persist($contact);
        $this->entityManager->flush();

        $this->queueStrategyCompute->compute($contact);
        $this->entityManager->flush();

        return 0;
    }

    /**
     * @return Entity\User
     */
    private function getRandomUser (): Entity\User
    {
        $qb = $this->entityManager
            ->getRepository(Entity\User::class)
            ->createQueryBuilder("u");

        $qb = $qb->andWhere($qb->expr()->isNotNull("u.project"));

        $qb = $qb->andWhere($qb
            ->expr()
            ->between("u.last_activity_at", ":start_last_activity_at", ":end_last_activity_at"))
            ->setParameter("start_last_activity_at", (new DateTime())->sub(DateInterval::createFromDateString("1 hours")))
            ->setParameter("end_last_activity_at", (new DateTime()));

        $qb = $qb->setMaxResults(10);

        $users = new ArrayCollection($qb->getQuery()->getResult());

        return $users[array_rand($users->toArray())];
    }

    /**
     * @throws Exception
     */
    private function randomPhoneNumber (): string
    {
        $result = "+7925";

        for($i = 0; $i < 7; $i++) {
            $result .= random_int(0, 9);
        }

        return $result;

    }
}
