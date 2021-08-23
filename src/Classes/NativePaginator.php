<?php

namespace Src\Classes;

use Doctrine\ORM as ORM;

class NativePaginator
{
    /**
     * @var ORM\NativeQuery
     */
    protected $query;
    protected $count;

    /**
     * @param ORM\NativeQuery $query
     */
    public function __construct($query)
    {
        $this->query = $query;
    }

    /**
     * Returns the total number of rows in the result set.
     *
     * @return integer
     */
    public function count()
    {
        if(!$this->count)
        {
            //change to a count query by changing the bit before the FROM
            $sql = explode(' FROM ', $this->query->getSql());
            $sql[0] = 'SELECT COUNT(*)';
            $sql = implode(' FROM ', $sql);

            $db = $this->query->getEntityManager()->getConnection();
            $this->count = (int) $db->fetchOne($sql, $this->query->getParameters()->toArray());
        }

        return $this->count;
    }

    /**
     * Returns an collection of items for a page.
     *
     * @return array
     */
    public function getQuery()
    {
        return clone $this->query;
    }
}