<?php


namespace Src\Exception\Http;


use Exception;

/**
 * Class ForbiddenException
 *
 * Код ответа на статус ошибки "HTTP 403 Forbidden" указывает,
 * что сервер понял запрос, но отказывается его авторизовать.
 *
 * Этот статус похож на 401, но в этом случае повторная аутентификация не будет иметь никакого значения.
 * Доступ запрещён и привязан к логике приложения (например, у пользователя не хватает прав доступа к
 * запрашиваемому ресурсу).
 *
 * @package Src\Exception\Http
 */
class ForbiddenException extends Exception implements IHTTPStatus
{
    const STATUS_CODE = 403;

    private $error_message;
    private string $error_code;
    private array $errors;

    /**
     * NotFoundException constructor.
     *
     * @param       $error_message
     * @param string $error_code
     * @param array $errors
     * @param       $previous
     */
    public function __construct($error_message, string $error_code = "forbidden", $errors = [], $previous = null)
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
     * @return string
     */
    public function getErrorCode()
    {
        return $this->error_code;
    }

    /**
     * @return int
     */
    public function getHttpStatusCode(): int
    {
        return self::STATUS_CODE;
    }

    /**
     * @return array|null
     */
    public function getErrors(): ?array
    {
        return $this->errors;
    }
}
