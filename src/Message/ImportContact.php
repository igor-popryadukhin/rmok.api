<?php


namespace Src\Message;


use Src\Entity\User;
use Symfony\Component\HttpFoundation\File\File;

class ImportContact
{
    private string $file;
    private User $user;


    /**
     * ImportContact constructor.
     *
     * @param string $file
     * @param User   $user
     */
    public function __construct(string $file, User $user)
    {
        $this->file = $file;
        $this->user = $user;
    }

    /**
     * @return File
     */
    public function getFile(): File
    {
        return $this->file;
    }

    /**
     * @return User
     */
    public function getUser(): User
    {
        return $this->user;
    }

}
