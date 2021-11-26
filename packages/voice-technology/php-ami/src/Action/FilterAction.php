<?php

namespace PHPAMI\Action;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class FilterAction extends ActionMessage
{
    /**
     * @param string $value
     * @param string $operation
     */
    public function __construct(string $value, string $operation = "Add")
    {
        parent::__construct(Action: "Filter");

        $this->setKey("Operation", $operation);
        $this->setKey("Filter", $value);
    }
}