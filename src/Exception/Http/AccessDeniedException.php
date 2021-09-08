<?php


namespace Src\Exception\Http;

use Exception;

/**
 * Class AccessDeniedException
 *
 * @package Src\Exception\Http
 */
class AccessDeniedException extends Exception implements IHTTPStatus
{
    const STATUS_CODE = 403;

    private $error_message;
    private $error_code;
    private $errors;

    /**
     * NotFoundException constructor.
     *
     * @param       $error_message
     * @param string $error_code
     * @param array $errors
     * @param       $previous
     */
    public function __construct($error_message, string $error_code = "access_denied", $errors = [], $previous = null)
    {
        parent::__construct($error_message, 0, $previous);

        $this->error_message = $error_message;
        $this->error_code = $error_code;
        $this->errors = $errors;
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

    /**
     * @return array|null
     */
    public function getErrors()
    {
        return $this->errors;
    }
}
