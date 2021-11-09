<?php

namespace PHPAMI\Action;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class PingAction extends ActionMessage
{
    public function __construct()
    {
        parent::__construct("Ping");
    }
}