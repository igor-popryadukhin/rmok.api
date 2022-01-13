<?php

namespace App\Message;

/**
 * Добавляет контактов в список автообзвона.
 */
final class AutodialerAddContacts
{


    /**
     * @param array $arguments    Аргументы поиска контактов.
     * @param int   $autodialerId Идентификатор автодозвона.
     * @param int   $originatorId Идентификатор пользователя для системного информирования.
     */
    public function __construct(
        private array $arguments,
        private int   $autodialerId,
        private int   $originatorId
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
    public function getOriginatorId(): int
    {
        return $this->originatorId;
    }
}
