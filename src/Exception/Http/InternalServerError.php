<?php


namespace App\Exception\Http;

use Exception;

/**
 * Код ответа сервера 500 Internal Server Error  указывает на то,
 * что сервер столкнулся с неожиданной ошибкой, которая помешала ему выполнить запрос.
 *
 * Этот код является обобщённым ответом на перехват всех исключений,
 * которые не были обработаны должным образом. Обычно это означает,
 * что сервер не смог найти более подходящего кода ответа.
 *
 * Зачастую администраторы сервера регистрируют (логируют) сообщения об ошибках,
 * подобных коду состояния 500 (включая дополнительную информацию о запросе),
 * чтобы предотвратить повторение ошибки в будущем.
 *
 * Class UnprocessableEntity
 *
 * @package App\Exception\Http
 */
class InternalServerError extends Exception implements IHTTPStatus
{
    const STATUS_CODE = 500;

    private string $error_message;
    private $error_code;
    private array $errors;

    /**
     * NotFoundException constructor.
     *
     * @param string $error_message
     * @param string $error_code
     * @param array  $errors
     * @param       $previous
     */
    public function __construct(string $error_message = "Internal Server Error", string $error_code = "internal_server_error", $errors = [], $previous = null)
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
