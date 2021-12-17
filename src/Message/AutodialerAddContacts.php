<?php

namespace App\Message;

/**
 * Добавляет контактов в список автообзвона.
 */
final class AutodialerAddContacts
{


    /**
     * @param array       $arguments    Аргументы поиска контактов.
     * @param int         $autodialerId Идентификатор автодозвона.
     * @param int         $userId       Идентификатор пользователя для системного информирования.
     * @param string|null $tabID        Уникальный идентификатор вкладки
     */
    public function __construct(
        private array   $arguments,
        private int     $autodialerId,
        private int     $userId,
        private ?string $tabID = null
    )
    {
    }

    /**
     * @return array
     */
    public function getArguments(): array
    {
        return $this->arguments;
    }

    /**
     * @return int
     */
    public function getAutodialerId(): int
    {
        return $this->autodialerId;
    }

    /**
     * @return int
     */
    public function getUserId(): int
    {
        return $this->userId;
    }

    /**
     * @return string|null
     */
    public function getTabID(): ?string
    {
        return $this->tabID;
    }
}
