<?php

namespace App\DQL\Mysql;

use Doctrine\ORM\Query\AST\Functions\FunctionNode;
use Doctrine\ORM\Query\Lexer;
use Doctrine\ORM\Query\Parser;
use Doctrine\ORM\Query\QueryException;
use Doctrine\ORM\Query\SqlWalker;

/**
 * Сравнивает два документа JSON. Возвращает true (1),
 * если два документа имеют общие пары ключ-значение или элементы массива.
 * Если оба аргумента являются скалярами, функция выполняет простой тест на равенство.
 */
class JsonOverlaps extends FunctionNode
{
    public const FUNCTION_NAME = 'JSON_OVERLAPS';

    private $field;
    private $document;

    public function getSql(SqlWalker $sqlWalker): string
    {
        $field = $sqlWalker->walkArithmeticPrimary($this->field);
        $document = $sqlWalker->walkArithmeticPrimary($this->document);

        return "JSON_OVERLAPS($field, $document)";
    }

    /**
     * @throws QueryException
     */
    public function parse(Parser $parser): void
    {
        $parser->match(Lexer::T_IDENTIFIER);
        $parser->match(Lexer::T_OPEN_PARENTHESIS);
        $this->field = $parser->ArithmeticPrimary();
        $parser->match(Lexer::T_COMMA);
        $this->document = $parser->ArithmeticPrimary();
        $parser->match(Lexer::T_CLOSE_PARENTHESIS);
    }
}
