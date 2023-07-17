<?php

namespace PHPAMI;

use PHPAMI\Exception\PHPAMIException;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class OutgoingMessage extends Message
{
    /**
     * String of the Class name to handle the Response to this Message.
     *
     * @var string
     */
    private $responseHandler = null;

    /**
     * Returns the class name of the response handler.
     *
     * @return string|null
     */
    public function getResponseHandler()
    {
        return $this->responseHandler;
    }

    /**
     * Установите обработчик ответа.
     *
     * @param $newResponseHandler
     *
     * @return void
     *
     * @throws \PHPAMI\Exception\PHPAMIException
     */
    public function setResponseHandler($newResponseHandler)
    {
        $className = '\\PHPAMI\\Response\\'.$newResponseHandler.'Response';
        if (class_exists($className, true) && is_a($className, "\PHPAMI\ResponseMessage", true)) {
            $this->responseHandler = $className;

            return;
        }

        throw new PHPAMIException('ResponseHandler '.$className.' could not be found. Please provide a fully qualified class name.');
    }
}
