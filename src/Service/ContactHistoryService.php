<?php

namespace App\Service;

use App\Entity;
use App\Repository\ContactHistoryRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Ramsey\Uuid\UuidInterface;

class ContactHistoryService
{
    public function __construct(
        private readonly ContactHistoryRepository $contactHistoryRepository
    ) {
    }

    public function getById(UuidInterface $id): ?Entity\ContactHistory
    {
        return $this->contactHistoryRepository->find($id);
    }

    /**
     * Вернёт историю контакта по идентификатору.
     */
    public function getContactHistoryByContactId(int $id, int $offset = 0, int $count = 50): Paginator
    {
        return $this->contactHistoryRepository->getContactHistoryByContactId(
            id: $id,
            offset: $offset,
            count: $count
        );
    }
}
