<?php


namespace Src\Message;


use Src\Entity\User;
use Symfony\Component\HttpFoundation\File\File;

class ImportContact
{
    private File $file;
    private User $user;


    /**
     * ImportContact constructor.
     *
     * @param File $file
     * @param User $user
     */
    public function __construct(File $file, User $user)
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
