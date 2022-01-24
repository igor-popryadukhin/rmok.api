<?php

namespace PHPAMI\Action;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class DBPutAction extends ActionMessage
{

    /**
     * @param string $family
     * @param string $key
     * @param string $val
     *
     */
    public function __construct(string $family, string $key, string $val)
    {
        parent::__construct(
            Action: "DBPut",
            Family: $family,
            Key: $key,
            Val: $val,
        );
        // $this->setResponseHandler("Agents");
    }
}