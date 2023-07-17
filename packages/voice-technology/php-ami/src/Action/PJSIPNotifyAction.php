<?php

namespace PHPAMI\Action;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class PJSIPNotifyAction extends ActionMessage
{
    /**
     * @param string|null $callID
     *
     * @throws \PHPAMI\Exception\PHPAMIException
     */
    public function __construct(
        string $channel,
        string $variable,
        string|null $callID = null
    ) {
        parent::__construct(
            Action: 'SIPnotify',
            Channel: $channel,
            Variable: $variable
        );

        if (!is_null($callID)) {
            $this->setKey('Call-ID', $callID);
        }

        $this->setResponseHandler('PJSIPNotify');
    }
}
