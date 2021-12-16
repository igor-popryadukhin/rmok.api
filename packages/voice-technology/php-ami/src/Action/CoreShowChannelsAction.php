<?php

namespace PHPAMI\Action;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class CoreShowChannelsAction extends ActionMessage
{
    /**
     * @throws \PHPAMI\Exception\PHPAMIException
     */
    public function __construct()
    {
        parent::__construct(Action: "CoreShowChannels");
        $this->setResponseHandler("CoreShowChannels");
    }
}