<?php


namespace App\Command;

use Doctrine\ORM\EntityManagerInterface;
use Exception;
use App\Entity\User;
use App\Entity\UserRole;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Class UserCalculationContactsCommand
 *
 * @package App\Command
 */
class UserCalculationContactsCommand extends Command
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
            ->setName("user:contact:calculate-count")
            ->setDescription("Выполнит пересчёт количества контактов для каждого пользователя")
            ->setHelp("Эта команда позволит вам подсчитать количество контактов для каждого пользователя в системе");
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
        $usersIterable = $this->entityManager
            ->createQueryBuilder()
            ->select("u")
            ->from(User::class, "u")
            ->getQuery()
            ->iterate();

        /** @var  $obj */
        foreach ($usersIterable as $row) {
            /** @var User $user */
            $user = $row[0];
            $user->setContactsCount($user->getContacts()->count());
        }

        $this->entityManager->flush();


        return 0;
    }

    /**
     * Поиск роли по идентификатору
     *
     * @param string $role
     *
     * @return mixed
     */
    private function findRole(string $role)
    {
        return $this->entityManager->getRepository(UserRole::class)->find($role);
    }
}
