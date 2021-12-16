<?php


namespace App\Entity;

/**
 *
 * Interface OrganizationFilterableInterface
 *
 * @package App\Entity
 */
interface OrganizationFilterableInterface
{
    /**
     *
     * Добавь этот интерфейс той сущности где реализуешь отношения
     * ManyToOne(targetEntity="Organization")
     * Это позволит выполнить фильтрацию на уровне SQL запроса
     *
     * Интерфейс выступает в качестве маркера, не более того.
     * Нечего добавлять в интерфейс не нужно!
     *
     * Не забудь реализовать логику фильтрации, само по себе работать не будет!
     *
     * @see https://www.doctrine-project.org/projects/doctrine-orm/en/2.8/reference/filters.html#filters
     *
     */

}
