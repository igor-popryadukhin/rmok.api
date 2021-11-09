<?php

namespace PHPAMI\Action;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class CommandAction extends ActionMessage
{

    /**
     * @param $command
     *
     * @throws \PHPAMI\Exception\PHPAMIException
     */
    public function __construct($command)
    {
        parent::__construct(Action: "Command");
        $this->setKey("Command", $command);
        $this->setResponseHandler("Command");
    }
}