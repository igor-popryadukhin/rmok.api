<?php

namespace App\Service;

use App\Entity;
use App\Repository\ContactHistoryRepository;
use App\Repository\ContactRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Ramsey\Uuid\Uuid;

class ContactService
{
    public function __construct(
        private readonly ContactRepository $contactRepository,
        private readonly ContactHistoryRepository $contactHistoryRepository
    ) {
    }

    public function create(Entity\Contact $contact)
    {
    }

    public function getById(Uuid $id): ?Entity\Contact
    {
        return $this->contactRepository->find($id);
    }

    public function getContactHistoryById(Uuid $id): Paginator
    {
        $this->contactRepository->getContactHistoryByContactId();
    }
}
