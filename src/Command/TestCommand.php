<?php

namespace App\Command;

use Exception;
use Opis\JsonSchema;
use RecursiveArrayIterator;
use RecursiveIteratorIterator;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class TestCommand extends Command
{
    private static array $found = [];

    /**
     * MakeUser constructor.
     */
    public function __construct()
    {
        parent::__construct();
    }

    protected function configure()
    {
        $this->setName('app:test');
    }

    /**
     * @throws Exception
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $validator = new JsonSchema\Validator();

        // Validating an object using schema as string
        $schema = <<<'JSON'
{
    "type": "object",
    "properties": {
        "name": {
            "type": "string"
        }
    }
}
JSON;

        $result = $validator->dataValidation((object) ['name' => 'John Doe'], $schema);

        dd($result->message());

        return 0;
    }

    public static function arrayRecursiveDiffKeys(mixed $expected, mixed $actual): mixed
    {
//        $aReturn = [];

        foreach ($expected as $expectedKey => $expectedItem) {
            $foundExpectedKey = null;
            $foundActualKey = null;
            foreach ($actual as $actualKey => $actualItem) {
                if ($expectedKey === $actualKey) {
                    $foundExpectedKey = $expectedKey;
                    $foundActualKey = $actualKey;
                }

                if (is_array($expectedItem) && is_array($actualItem)) {
                    self::arrayRecursiveDiffKeys($expectedItem, $actualItem);
                }
            }

            if ($foundExpectedKey) {
                self::$found[] = [$foundActualKey, $foundExpectedKey];
            }
        }

        return self::$found;
    }

    public function recursiveKeyExists(array $array, $key)
    {
        $iterator = new RecursiveArrayIterator($array);
        $recursive = new RecursiveIteratorIterator($iterator, RecursiveIteratorIterator::SELF_FIRST);
        foreach ($recursive as $k => $item) {
            if (is_array($item)) {
                if ($k === $key) {
                    return true;
                }
            } else {
                if ($item === $key) {
                    return true;
                }
            }
        }

        return false;
    }

    public function recursiveCallFunction(array $array, callable $callback)
    {
        $iterator = new RecursiveArrayIterator($array);
        $recursive = new RecursiveIteratorIterator($iterator, RecursiveIteratorIterator::SELF_FIRST);
        foreach ($recursive as $ak => $va) {
            $callback($ak, $va);
        }
    }
}
