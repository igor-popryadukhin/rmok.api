<?php


namespace App\Classes;


use App\Entity\User;
use Symfony\Component\Security\Core\Security;

/**
 *
 * Добавляем имя пользователя в логирование ['extra']['user']
 *
 * Class SipProcessor
 *
 * @package App\Classes
 */
class SipProcessor
{

    private Security $security;

    /**
     * LoggerDBHandler constructor.
     *
     * @param Security               $security
     */
    public function __construct(Security $security)
    {
        $this->security = $security;
    }

    public function __invoke(array $record): array
    {
        $user = $this->security->getUser();

        if ($user instanceof User) {
            $record['extra']['user'] = "USER: {id: {$user->getId()}, \"full_name\": \"{$user->getFirstName()} {$user->getLastName()}\" }";
        }

        return $record;
    }
}
