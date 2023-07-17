<?php

namespace PHPAMI\Response;

use PHPAMI\ResponseMessage;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class PJSIPNotifyResponse extends ResponseMessage
{
    public function isCommandFinished(): bool
    {
        var_dump($this->getMessage());

        return false !== stristr($this->getMessage(), ' ');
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
