<?php


namespace Src\Command;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Faker as Faker;
use Src\Entity as Entity;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\Update;

/**
 * MakeContact
 *
 * @package App\Command
 */
class MakeContact extends Command
{
    private EntityManagerInterface $entityManager;
    private HubInterface $hub;

    /**
     * MakeUser constructor.
     *
     * @param EntityManagerInterface $entityManager
     */
    public function __construct(EntityManagerInterface $entityManager, HubInterface $hub)
    {
        parent::__construct();
        $this->entityManager = $entityManager;
        $this->hub = $hub;
    }

    /**
     *
     */
    protected function configure()
    {
        $this
            ->setName("make:contact")
            ->setDescription("")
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

        $phoneNumber = new Entity\ContactPhone();
        $phoneNumber->setRaw($this->randomPhoneNumber());
        $phoneNumber->setInternational($phoneNumber->getRaw());
        $phoneNumber->setLabel("Персональный");
        $phoneNumber->setContact($contact);
        $phoneNumber->setCountryCode("RU");
        $phoneNumber->setCountryCallingCode("7");
        $this->entityManager->persist($phoneNumber);

        $contact->getPhones()->add($phoneNumber);
        $contact->setDefaultPhone($phoneNumber);

        $this->entityManager->persist($contact);
        $this->entityManager->flush();

        $this->ssePublish($randomUser);

        return 0;
    }

    /**
     * @return void
     */
    private function ssePublish (Entity\User $user)
    {
        $topic = sprintf("user-%d-new-contact", $user->getId()); // Only browser
        $update = new Update([$topic], "", false, null, $topic);

        // The Publisher service is an invokable object
        $this->hub->publish($update);
    }

    /**
     * @return Entity\User
     */
    private function getRandomUser (): Entity\User
    {
        $userRepository = $this->entityManager
            ->getRepository(Entity\User::class);

        $users = new ArrayCollection($userRepository->findBy([
            "login" => [
                "milana.procenko",
                "igor.popryadukhin",
                "alieva.janna",
            ]
        ], null, 1000));

        return $users[array_rand($users->toArray(), 1)];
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
