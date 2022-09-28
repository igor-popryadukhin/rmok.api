<?php

namespace PHPAMI\Response;

use PHPAMI\ResponseMessage;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class QueueSummaryResponse extends ResponseMessage
{
    /**
     * Возвращает true, если этот ответ содержит сообщение: вывод команды следует
     */
    public function isCommandFinished(): bool
    {
        return false !== stristr($this->getMessage(), 'Queue summary will follow');
    }

    /**
     * Constructor.
     *
     * @param string $rawContent literal message as received from ami
     *
     * @return void
     */
    public function __construct($rawContent)
    {
        parent::__construct($rawContent);
        $this->completed = $this->isCommandFinished();
    }
}
