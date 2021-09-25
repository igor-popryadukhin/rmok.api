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
            $sql = $this->query->getSql();
            $sql = preg_replace("/(limit | offset).*?$/si", "", $sql);

            // Определить наличие признака группирования.
            if (preg_match("/FROM.*?GROUP\s+BY/mis", $sql)) {
                $sql = "SELECT COUNT(*) FROM ($sql) t";
            } else {
                $sql = explode(' FROM ', $sql);
                $sql[0] = 'SELECT COUNT(*)';
                $sql = implode(' FROM ', $sql);
            }

            $db = $this->query->getEntityManager()->getConnection();
            $params = [];
            foreach ($this->query->getParameters() as $parameter) {
                $params[$parameter->getName()] = $parameter->getValue();
            }
            $this->count = (int) $db->fetchOne($sql, $params);
        }

        return $this->count;
    }

    /**
     *
     * @return \Doctrine\ORM\NativeQuery
     */
    public function getQuery(): ORM\NativeQuery
    {
        return $this->query;
    }
}