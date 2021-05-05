<?php

namespace Src\Tests\Src\Service;


use DateInterval;
use DatePeriod;
use DateTime;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;


/**
 * Class StatisticTest
 *
 * @package Tests\Src\Service
 */
class StatisticTest extends WebTestCase
{

    public function testTotalCallClients()
    {
        self::bootKernel();

        $container = self::$kernel->getContainer();
        $statistic = $container->get("src.service.statistic");

        self::assertIsInt($statistic->totalCallClients([]));
        self::assertIsInt($statistic->totalCallClients([
            "period" => new DatePeriod(new DateTime(), new DateInterval("P1D"), new DateTime()),
            "group_id" => 1,
            "owner_id" => 1,
            "creator_id" => 1,
            "status_id" => 1,
            "contact_created_at" => new DatePeriod(new DateTime(), new DateInterval("P1D"), new DateTime()),
        ]));
    }
}
