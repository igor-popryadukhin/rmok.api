<?php

namespace PHPAMI\Action;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class DeviceStateListAction extends ActionMessage
{

    /**
     * @param $command
     *
     * @throws \PHPAMI\Exception\PHPAMIException
     */
    public function __construct()
    {
        parent::__construct(Action: "DeviceStateList");
        $this->setResponseHandler("DeviceStateList");
    }
}