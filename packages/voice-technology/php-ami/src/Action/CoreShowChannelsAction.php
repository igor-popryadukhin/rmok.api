<?php

namespace PHPAMI\Action;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class CoreShowChannelsAction extends ActionMessage
{
    /**
     * @param string      $channel
     * @param string      $exten
     * @param string|null $context
     */
    public function __construct()
    {
        parent::__construct("CoreShowChannel");
    }
}