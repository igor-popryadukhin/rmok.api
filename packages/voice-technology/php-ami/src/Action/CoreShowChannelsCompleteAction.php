<?php

namespace PHPAMI\Action;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class CoreShowChannelsCompleteAction extends ActionMessage
{
    public function __construct()
    {
        parent::__construct("CoreShowChannelsComplete");
    }
}