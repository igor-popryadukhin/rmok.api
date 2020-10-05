<?php


namespace App\Security;

/**
 * Interface AccountInterface
 * @package App\Security
 */
interface AccountInterface
{
    public function getUserId(): int;
    public function getUser();
    public function getAccount();
}
