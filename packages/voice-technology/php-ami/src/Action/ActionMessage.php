<?php

namespace PHPAMI\Action;

use PHPAMI\Exception\PHPAMIException;
use PHPAMI\OutgoingMessage;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class ActionMessage extends OutgoingMessage
{
    /**
     * Constructor.
     *
     * @param string $what Action command.
     *
     * @return void
     */
    public function __construct(...$params)
    {
        parent::__construct();

        foreach ($params as $key => $value) {
            if (!is_null($value)) {
                $this->setKey(ucfirst(strtolower($key)), $value);
            }
        }

        $this->setKey("ActionID", uniqid("aid-", true));
    }

    /**
     * Устанавливает идентификатор действия.
     *
     * ActionID может содержать не более 69 символов, согласно
     * {@link https://issues.asterisk.org/jira/browse/14847 Asterisk Issue 14847}.
     *
     * Поэтому мы вызовем исключение, если ActionID будет слишком длинным.
     *
     * @param string $actionID ID Действия, по которому это действие будет известно
     *
     * @return void
     * @throws PHPAMIException Если ActionID превышает 69 символов
     */
    public function setActionID(string $actionID)
    {
        if (0 == strlen($actionID)) {
            throw new PHPAMIException("ActionID cannot be empty.");
        }

        if (strlen($actionID) > 69) {
            throw new PHPAMIException("ActionID can be at most 69 characters long.");
        }

        $this->setKey("ActionID", $actionID);
    }
}