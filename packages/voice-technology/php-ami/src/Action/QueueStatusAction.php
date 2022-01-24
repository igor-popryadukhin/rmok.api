<?php

namespace PHPAMI\Action;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class  QueueStatusAction extends ActionMessage
{

    /**
     * @param string      $queue
     * @param string|null $member
     *
     * @throws \PHPAMI\Exception\PHPAMIException
     */
    public function __construct(string $queue, string|null $member = null)
    {
        parent::__construct(Action: "QueueStatus");

        $this->setKey("Queue", $queue);

        if ($member) {
            $this->setKey("Member", $member);
        }

        $this->setResponseHandler("QueueStatus");
    }
}