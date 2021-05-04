<?php


namespace Src\Exception\Http;

use Exception;

/**
 * Код состояния ответа HTTP 422 Invalid file type mime указывает,
 * не правильный тип файла (расширение файла)
 *
 * Class MimeTypeException
 *
 * @package Src\Exception\Http
 */
class MimeTypeException extends Exception implements IHTTPStatus
{
    const STATUS_CODE = 422;

    private $error_message;
    private $error_code;
    private $errors;

    /**
     * NotFoundException constructor.
     *
     * @param       $error_message
     * @param       $error_code
     * @param array $errors
     * @param       $previous
     */
    public function __construct($error_message = "Invalid file type mime", $error_code = "file_not_mime_type", $errors = [], $previous = null)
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
