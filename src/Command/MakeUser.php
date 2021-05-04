<?php


namespace Src\Command;

use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Src\DBAL\RoleType;
use Src\Entity\User;
use Src\Entity\UserRole;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Class MakeUser
 *
 * @package App\Command
 */
class MakeUser extends Command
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
            ->setName("user:make")
            ->setDescription("Создание нового пользователя")
            ->setHelp("Эта команда позволит вам создать нового пользователя")
            ->addArgument("login", InputArgument::REQUIRED)
            ->addArgument("password", InputArgument::REQUIRED)
            ->addArgument(
                "role",
                InputArgument::OPTIONAL,
                sprintf("Роль пользователя в системе (по умолчанию %s)", RoleType::R_OPERATOR),
                RoleType::R_OPERATOR
            );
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
        $user = new User();
        $user->setLogin($input->getArgument("login"));
        $user->setPassword(password_hash($input->getArgument("password"), PASSWORD_BCRYPT));

        $role = $input->getArgument("role");

        if (!in_array($role, RoleType::toArray())) {
            throw new Exception(sprintf("Роль %s не определена!", RoleType::R_OPERATOR));
        }

        $user->setRole($this->findRole($role));

        try {
            $this->entityManager->persist($user);
            $this->entityManager->flush();

            $output->writeln([
                "",
                "  <info>Пользователь успешно создан</info>",
                "  <info>====================</info>",
                sprintf("  <info>Логин: %s</info>", $user->getLogin()),
                sprintf("  <info>Пароль: %s</info>", $input->getArgument("password")),
                "",
            ]);

        } catch (Exception $exception) {
            switch ($exception->getErrorCode()) {
                case 1062:
                {
                    $output->writeln([
                        "",
                        sprintf("  <error>Пользователь %s уже сущетвует!</error>", $user->getLogin()),
                        "  <error>====================</error>",
                        "  <error>Придумайте другой логин.</error>",
                        "  "
                    ]);
                }
                default:
                {
                    $output->writeln([
                        sprintf("  <error>Пользователь %s уже сущетвует!</error>", $exception->getMessage()),
                    ]);
                }
            }
        }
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
