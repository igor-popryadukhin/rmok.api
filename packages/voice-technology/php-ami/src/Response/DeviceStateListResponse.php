<?php

namespace PHPAMI\Response;

use PHPAMI\ResponseMessage;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class DeviceStateListResponse extends ResponseMessage
{
    protected $output = [];

    /**
     * Возвращает true, если этот ответ содержит сообщение: вывод команды следует
     *
     * @return boolean
     */
    public function isCommandFinished(): bool
    {
        return stristr($this->getMessage(), "Device State Changes will follow") !== false;
    }

    /**
     * Возвращает результат вывода команды
     *
     * @return string
     */
    public function getCommandOutput(): string
    {
        return implode(self::EOL, $this->getKey("Output"));
    }

    /**
     * Returns Command output result array
     *
     * @return array of string
     */
    public function getCommandOutputArray(): array
    {
        return $this->output;
    }

    /**
     * Переопределить реализацию Message.php setSanitizedKey для анализа строк вывода,
     * сгенерированных CommandAction
     *
     * @param $key
     * @param $value
     *
     * @return array of string
     * @throws \PHPAMI\Exception\PHPAMIException
     */
    protected function setSanitizedKey($key, $value)
    {
        $key = strtolower((string)$key);
        if ($key === 'actionid') {
            $this->keys[$key] = (string)$this->sanitizeInput($value);
        } elseif ($key === 'output') {
            array_push($this->output, (string)$this->sanitizeInput($value));
            $this->keys[$key] = $this->output;
        } else {
            $this->keys[$key] = $this->sanitizeInput($value);
        }
    }

    /**
     * Constructor.
     *
     * @param string $rawContent Literal message as received from ami.
     *
     * @return void
     */
    public function __construct($rawContent)
    {
        parent::__construct($rawContent);
        $this->completed = $this->isCommandFinished();
    }
}