<?php

namespace App\Classes;

use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Class RequestProcessor.
 */
class RequestProcessor
{
    protected RequestStack $request;

    /**
     * RequestProcessor constructor.
     */
    public function __construct(RequestStack $request)
    {
        $this->request = $request;
    }

    public function processRecord(array $record): array
    {
        $req = $this->request->getCurrentRequest();
        $record['extra']['query_string'] = $req->getQueryString();
        $record['extra']['user-agent'] = $req->headers->get('User-Agent');
        $record['extra']['request'] = $req->request->all();

        return $record;
    }
}
