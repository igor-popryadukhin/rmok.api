<?php


namespace App\Exception\Http;

use Exception;

/**
 * Код состояния ответа HTTP 422 Unprocessable Entity указывает,
 * что сервер понимает тип содержимого в теле запроса и синтаксис
 * запроса является правильным, но серверу не удалось обработать
 * инструкции содержимого.
 *
 * Class UnprocessableEntity
 *
 * @package App\Exception\Http
 */
class UnprocessableEntity extends Exception implements IHTTPStatus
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
    public function __construct($error_message = "Unprocessable Entity", $error_code = "unprocessable_entity", $errors = [], $previous = null)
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
