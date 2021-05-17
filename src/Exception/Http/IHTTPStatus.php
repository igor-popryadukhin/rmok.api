<?php


namespace Src\Exception\Http;

/**
 * Interface IHTTPStatus
 *
 * @package Src\Exception\Http
 */
interface IHTTPStatus
{
    public function getErrorMessage();

    public function getErrorCode();

    public function getHttpStatusCode();

    public function getErrors();
}
