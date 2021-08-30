<?php


namespace Src\Classes;

/**
 * @deprecated
 */
class ObjectResult
{
    private int $count;
    private $data;

    /**
     * ObjectResult constructor.
     *
     * @param $count
     * @param $data
     */
    public function __construct($count, $data)
    {
        $this->count = $count;
        $this->data = $data;
    }

    /**
     * @return int
     */
    public function getCount(): int
    {
        return $this->count;
    }

    /**
     * @return mixed
     */
    public function getData()
    {
        return $this->data;
    }
}