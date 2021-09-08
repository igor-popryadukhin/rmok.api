<?php

namespace Src\Classes;

use Doctrine\ORM as ORM;

/**
 * NativePaginator
 */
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
     * @throws \Doctrine\DBAL\Exception
     */
    public function count(): int
    {
        if(!$this->count)
        {
            //change to a count query by changing the bit before the FROM
            $sql = explode(' FROM ', $this->query->getSql());
            $sql[0] = 'SELECT COUNT(*)';
            $sql = implode(' FROM ', $sql);

            // Удалить ограничители
            $sql = preg_replace("/(limit | order by).*?$/mis", "", $sql);

            $db = $this->query->getEntityManager()->getConnection();
            $this->count = (int) $db->fetchOne($sql, $this->query->getParameters()->toArray());
        }

        return $this->count;
    }

    /**
     *
     * @return \Doctrine\ORM\NativeQuery
     */
    public function getQuery(): ORM\NativeQuery
    {
        return clone $this->query;
    }
}