<?php


namespace Src\Message;


use Src\Entity\User;
use Symfony\Component\HttpFoundation\File\File;

class ImportContact
{
    private string $fileName;
    private User $user;


    /**
     * ImportContact constructor.
     *
     * @param string $fileName
     * @param User   $user
     */
    public function __construct(string $fileName, User $user)
    {
        $this->fileName = $fileName;
        $this->user = $user;
    }

    /**
     * @return string
     */
    public function getFileName(): string
    {
        return $this->fileName;
    }

    /**
     * @return User
     */
    public function getUser(): User
    {
        return $this->user;
    }

}
