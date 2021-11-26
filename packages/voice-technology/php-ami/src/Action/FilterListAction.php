<?php

namespace PHPAMI\Action;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class FilterListAction extends ActionMessage
{

    /**
     * @param $command
     *
     * @throws \PHPAMI\Exception\PHPAMIException
     */
    public function __construct()
    {
        parent::__construct(Action: "FilterList");
        $this->setResponseHandler("FilterList");
    }
}