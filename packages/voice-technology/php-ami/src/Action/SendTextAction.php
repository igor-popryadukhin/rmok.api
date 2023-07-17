<?php

namespace PHPAMI\Action;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class SendTextAction extends ActionMessage
{
    /**
     * @throws \PHPAMI\Exception\PHPAMIException
     */
    public function __construct(
        string $channel,
        string $message,
        string $contentType = 'text'
    ) {
        parent::__construct(
            Action: 'SendText',
            Channel: $channel,
            Message: $message
        );

        $this->setKey('[Content-Type:]', $contentType);

        $this->setResponseHandler('SendText');
    }
}
