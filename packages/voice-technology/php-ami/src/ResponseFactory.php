<?php

namespace PHPAMI;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class ResponseFactory
{
    private $responseClassMapping = [];

    /**
     * This is our factory method.
     *
     * @param string          $message          сообщение, полученное от ami
     * @param OutgoingMessage $requestingAction
     *
     * @return ResponseMessage
     */
    public function createFromRaw($message, $requestingAction = null)
    {
        $responseHandlerClass = '\\PHPAMI\\Response\\GenericResponse';
        if ($requestingAction && $requestingAction->getResponseHandler()) {
            $responseHandlerClass = $requestingAction->getResponseHandler();
        }

        return new $responseHandlerClass($message);
    }
}
