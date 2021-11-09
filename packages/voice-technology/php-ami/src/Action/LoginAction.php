<?php

namespace PHPAMI\Action;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class LoginAction extends ActionMessage
{
    /**
     * @param string $channel
     * @param string $exten
     * @param null   $context
     */
    public function __construct(string $channel, string $exten, $context = null)
    {
        parent::__construct("Login");
        $this->setKey("Username", $channel);
        $this->setKey("Secret", $exten);

        if (null !== $context) {
            $this->setKey("Events", $context);
        }
    }
}