<?php

namespace PHPAMI\Action;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class  QueueSummaryAction extends ActionMessage
{

    /**
     * @param string $name
     *
     * @throws \PHPAMI\Exception\PHPAMIException
     */
    public function __construct(string $name)
    {
        parent::__construct(Action: "QueueSummary");
        $this->setKey("Queue", $name);

        $this->setResponseHandler("QueueSummary");
    }
}