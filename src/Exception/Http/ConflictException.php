<?php


namespace Src\Exception\Http;

use Exception;

/**
 * HTTP 409 Conflict код состояния ответа указывает на конфликт запроса с текущим состоянием сервера.
 *
 * Конфликты чаще всего возникают в ответ на PUT запрос. Например, вы можете получить ответ 409
 * при загрузке файла, который старше, чем тот, который уже существует на сервере, что приводит к
 * конфликту управления версиями.
 *
 * Class ConflictException
 *
 * @package Src\Exception\Http
 */
class ConflictException extends Exception implements IHTTPStatus
{
    const STATUS_CODE = 409;

    private $error_message;
    private $error_code;
    private $errors;

    /**
     * ConflictException constructor.
     *
     * @param       $error_message
     * @param       $error_code
     * @param array $errors
     * @param null  $previous
     */
    public function __construct($error_message, $error_code = "conflict", $errors = [], $previous = null)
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
        return $this->error_message ?? "Запрос не может быть выполнен из-за конфликтного обращения к ресурсу.";
    }

    /**
     * @return mixed
     */
    public function getErrorCode()
    {
        return $this->error_code ?? "conflict";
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
