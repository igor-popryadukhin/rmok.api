<?php

namespace App\Exception\Http;

/**
 * Interface IHTTPStatus.
 */
interface IHTTPStatus
{
    public function getErrorMessage();

    public function getErrorCode();

    public function getHttpStatusCode();

    public function getErrors();
}
