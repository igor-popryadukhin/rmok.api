<?php

namespace PHPAMI\Action;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class OriginateAction extends ActionMessage
{
    /**
     * @param mixed ...$params
     */
    public function __construct(...$params)
    {
        parent::__construct($params);
    }
}