<?php

namespace PHPAMI\Action;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class OriginateAction extends ActionMessage
{
    /**
     * @param string      $channel
     * @param string      $exten
     * @param string|null $context
     */
    public function __construct(
        string $channel,
        string $exten,
        ?string $context = null
    )
    {
        parent::__construct("Originate");

        $this->setKey("Channel", $channel);
        $this->setKey("Exten", $exten);
        if ($context) {
            $this->setKey("Context", $context);
        }

    }
}