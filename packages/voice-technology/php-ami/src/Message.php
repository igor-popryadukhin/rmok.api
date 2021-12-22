<?php
namespace PHPAMI;

use PHPAMI\Exception\PHPAMIException;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
abstract class Message
{
    /**
     * End Of Line means this token.
     * @var string
     */
    const EOL = "\r\n";

    /**
     * End Of Message means this token.
     * @var string
     */
    const EOM = "\r\n\r\n";

    /**
     * Message content, line by line. This is what it gets sent
     * or received literally.
     * @var string[]
     */
    protected $lines;

    /**
     * Metadata. Message variables (key/value).
     * @var string[]
     */
    protected $variables;

    /**
     * Metadata. Message "keys" i.e: Action: login
     * @var string[]
     */
    protected $keys;

    /**
     * Created date (unix timestamp).
     * @var integer
     */
    protected $createdDate;

    /**
     * Serialize helper function.
     *
     * @return string[]
     */
    public function __sleep()
    {
        return array("lines", "variables", "keys", "createdDate");
    }

    /**
     * Returns created date.
     *
     * @return integer
     */
    public function getCreatedDate()
    {
        return $this->createdDate;
    }

    /**
     * Adds a variable to this message.
     *
     * @param string $key   Variable name.
     * @param string $value Variable value.
     *
     * @return void
     */
    public function setVariable($key, $value)
    {
        $this->variables[$key] = $value;
    }

    /**
     * Returns a variable by name.
     *
     * @param string $key Variable name.
     *
     * @return string
     */
    public function getVariable($key)
    {
        if (!isset($this->variables[$key])) {
            return null;
        }
        return $this->variables[$key];
    }

    /**
     * Sanitize incoming value
     *
     * @param string $value Key value.
     *
     * @return bool|float|int|string|null and sanitized value
     * @throws \PHPAMI\Exception\PHPAMIException
     */
    protected function sanitizeInput($value)
    {
        if (!isset($value) || $value === null || strlen($value) == 0) {
            return null;
        } elseif (is_numeric($value)) {
            // index access is safe as is_numeric("") === false
            if ($value[0] === "0" || $value[0] === "+") {
                // Return as string if there"s a leading zero or plus sign to avoid losing information
                return $value;
            }
            if (filter_var($value, FILTER_VALIDATE_INT, FILTER_FLAG_ALLOW_HEX | FILTER_FLAG_ALLOW_OCTAL)) {
                return intval($value, 0);
            }
            if (filter_var($value, FILTER_VALIDATE_FLOAT, FILTER_FLAG_ALLOW_FRACTION | FILTER_FLAG_ALLOW_THOUSAND | FILTER_FLAG_ALLOW_SCIENTIFIC)) {
                return (float)$value;
            }
            return (double)$value;
        } elseif (is_string($value)) {
            //if (filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE))
            //    return (boolean)$value;
            if (strcasecmp($value, "on") === 0 || strcasecmp($value, "true") === 0 || strcasecmp($value, "yes") === 0) {
                return true;
            }
            if (strcasecmp($value, "off") === 0 || strcasecmp($value, "false") === 0 || strcasecmp($value, "no") === 0) {
                return false;
            }
            if (filter_var($value, FILTER_SANITIZE_STRING, FILTER_NULL_ON_FAILURE)) {
                return (string)$value;
            }
            if (filter_var($value, FILTER_SANITIZE_FULL_SPECIAL_CHARS, FILTER_NULL_ON_FAILURE)) {
                return htmlspecialchars($value, ENT_QUOTES);
            }
            throw new PHPAMIException("Incoming String is not sanitary. Skipping: '" . $value . "'\n");
        } else {
            throw new PHPAMIException("Don't know how to convert: '" . $value . "'\n");
        }
    }

    /**
     * Adds a variable to this message.
     *
     * @param string $key   Key name (i.e: Action).
     * @param string $value Key value.
     *
     * @return void
     */
    protected function setKey($key, $value)
    {
        $key = strtolower(trim((string)$key));
        $this->keys[$key] = trim((string)$value);
    }

    /**
     * Adds a variable to this message after sanitizing it first.
     *
     * @param string $key   Key name (i.e: Action).
     * @param string $value Key value.
     *
     * @return void
     * @throws \PHPAMI\Exception\PHPAMIException
     */
    protected function setSanitizedKey($key, $value)
    {
        $key = strtolower((string)$key);

        // Игнорировать дезинфекцию
        $ignoreSanitization = [
            "actionid",
            "uniqueid",
            "linkedid",
            "accountcode",
            "calleridnum",
            "destcalleridnum",
            "destconnectedlinenum",
            "destuniqueid",
            "destlinkedid",
            "destexten",
            "destaccountcode",
            "connectedlinenum",
            "calleridnum",
            "exten",
            "extension"
        ];
        if (in_array($key, $ignoreSanitization)) {
            $this->keys[$key] = $value;
        } else {
            $this->keys[$key] = $this->sanitizeInput($value);
        }
    }

    /**
     * Возвращает значение по ключу.
     *
     * @param string $key
     *
     * @return string
     */
    public function getKey(string $key): mixed
    {
        $key = strtolower($key);
        if (!isset($this->keys[$key])) {
            return null;
        }
        return $this->keys[$key];
    }

    /**
     * Проверяет, существует ли указанный ключ.
     *
     * @param string $key Key name (i.e: Action).
     *
     */
    public function hasKey(string $key): bool
    {
        return key_exists(strtolower($key), $this->keys);
    }

    /**
     * Returns all keys for this message.
     *
     * @return string[]
     */
    public function getKeys()
    {
        return $this->keys;
    }

    /**
     * Returns all variabels for this message.
     *
     * @return string[]
     */
    public function getVariables()
    {
        return $this->variables;
    }

    /**
     * Returns the end of message token appended to the end of a given message.
     *
     * @param $message
     * @return string
     */
    protected function finishMessage($message)
    {
        return $message . self::EOL . self::EOL;
    }

    /**
     * Returns the string representation for an ami action variable.
     *
     * @param string $key
     * @param string $value
     *
     * @return string
     */
    private function serializeVariable($key, $value)
    {
        return "Variable: $key=$value";
    }

    /**
     * Gives a string representation for this message, ready to be sent to
     * ami.
     *
     * @return string
     */
    public function serialize()
    {
        $result = array();
        foreach ($this->getKeys() as $k => $v) {
            $result[] = $k . ": " . $v;
        }
        foreach ($this->getVariables() as $k => $v) {
            if (is_array($v)) {
                foreach ($v as $singleValue) {
                    $result[] = $this->serializeVariable($k, $singleValue);
                }
            } else {
                $result[] = $this->serializeVariable($k, $v);
            }
        }
        $mStr = $this->finishMessage(implode(self::EOL, $result));
        return $mStr;
    }

    /**
     * Returns key: "ActionID".
     *
     * @return string
     */
    public function getActionID()
    {
        return $this->getKey("ActionID");
    }

    /**
     * Constructor.
     *
     * @return void
     */
    public function __construct()
    {
        $this->lines = array();
        $this->variables = array();
        $this->keys = array();
        $this->createdDate = time();
    }
}