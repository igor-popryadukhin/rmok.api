<?php

namespace PHPAMI\Action;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AgentsAction extends ActionMessage
{

    /**
     * @throws \PHPAMI\Exception\PHPAMIException
     */
    public function __construct()
    {
        parent::__construct(Action: "Agents");
        $this->setResponseHandler("Agents");
    }
}