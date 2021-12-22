<?php

namespace PHPAMI\Response;

use PHPAMI\ResponseMessage;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class QueueSummaryResponse extends ResponseMessage
{
    /**
     * Возвращает true, если этот ответ содержит сообщение: вывод команды следует
     *
     * @return boolean
     */
    public function isCommandFinished(): bool
    {
        return stristr($this->getMessage(), "Queue summary will follow") !== false;
    }

    /**
     * Constructor.
     *
     * @param string $rawContent Literal message as received from ami.
     *
     * @return void
     */
    public function __construct($rawContent)
    {
        parent::__construct($rawContent);
        $this->completed = $this->isCommandFinished();
    }
}