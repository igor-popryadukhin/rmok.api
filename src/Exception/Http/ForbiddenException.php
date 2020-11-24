<?php


namespace Src\Exception\Http;


use Exception;

/**
 * Class ForbiddenException
 * @package Src\Exception\Http
 */
class ForbiddenException extends Exception implements IHTTPStatus
{
    const STATUS_CODE = 403;

    private $error_message;
    private $error_code;

    /**
     * NotFoundException constructor.
     * @param $error_message
     * @param $error_code
     * @param $previous
     */
    public function __construct($error_message, $error_code = "forbidden", $previous = null)
    {
        parent::__construct($error_message, 0, $previous);

        $this->error_message = $error_message;
        $this->error_code = $error_code;
    }

    /**
     * @return mixed
     */
    public function getErrorMessage()
    {
        return $this->error_message;
    }

    /**
     * @return mixed
     */
    public function getErrorCode()
    {
        return $this->error_code;
    }

    /**
     * @return int
     */
    public function getHttpStatusCode()
    {
        return self::STATUS_CODE;
    }
}
