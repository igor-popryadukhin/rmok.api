<?php


namespace Src\Exception\Http;

use Exception;

/**
 * Class UnprocessableEntity
 * @package Src\Exception\Http
 */
class UnprocessableEntity extends Exception implements IHTTPStatus
{
    const STATUS_CODE = 422;

    private $error_message;
    private $error_code;
    private $errors;

    /**
     * NotFoundException constructor.
     * @param $error_message
     * @param $error_code
     * @param $previous
     * @param array $errors
     */
    public function __construct(
        $error_message = "Unprocessable Entity",
        $error_code = "unprocessable_entity",
        $previous = null,
        $errors = null
    )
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
