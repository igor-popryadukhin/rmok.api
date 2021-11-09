<?php

namespace PHPAMI\Response;

use PHPAMI\ResponseMessage;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class GenericResponse extends ResponseMessage
{
    /**
     * @param $rawContent
     */
    public function __construct($rawContent)
    {
        parent::__construct($rawContent);
    }
}