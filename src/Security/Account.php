<?php


namespace App\Security;


use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Exception;

class Account implements AccountInterface
{
    private int $user_id;
    private ?User $user = null;
    private EntityManagerInterface $entityManager;

    /**
     * Account constructor.
     * @param EntityManagerInterface $entityManager
     */
    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }

    /**
     * @return int
     * @throws Exception
     */
    public function getUserId(): int
    {
        if (!is_int($this->user_id)) {
            throw new Exception('First run setUserId (<number>)');
        }
        return $this->user_id;
    }

    /**
     * @param int $user_id
     */
    public function setUserId(int $user_id): void
    {
        $this->user_id = $user_id;
    }

    /**
     * @return User|null
     * @throws Exception
     */
    public function getUser(): ?User
    {
        if (!$this->user instanceof User) {
            $this->user = $this->entityManager->getRepository(User::class)->find($this->getUserId());
        }
        return $this->user;
    }

    public function getAccount()
    {
        // TODO: Implement getAccount() method.
    }
}
