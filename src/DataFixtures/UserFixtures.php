<?php

namespace App\DataFixtures;

use App\DBAL\GenderType;
use App\Entity\User;
use App\Entity\UserPBXConfig;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use stdClass;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class UserFixtures extends Fixture implements DependentFixtureInterface
{
    public static string $USER_ADMIN_REFERENCE = 'uuid:84b098cf-a88a-11ec-ac94-0242ac1e0002';
    public static string $USER_OPERATOR_REFERENCE = 'uuid:84b09416-a88a-11ec-ac94-0242ac1e0002';

    public static array $users = [
        [
            'reference' => 'uuid:84b098cf-a88a-11ec-ac94-0242ac1e0002',
            'reference_country' => 'country:ru',
            'reference_timezone' => 'Europe/Moscow',
            'first_name' => 'Игорь',
            'last_name' => 'Попрядухин',
            'middle_name' => 'Игоревич',
            'gender' => GenderType::MALE,
            'login' => 'admin',
            'password' => 'admin',
            'role' => ['ROLE_ADMIN'],
            'uuid' => '84b098cf-a88a-11ec-ac94-0242ac1e0002',
        ],
        [
            'reference' => 'uuid:84b09416-a88a-11ec-ac94-0242ac1e0002',
            'reference_country' => 'country:ru',
            'reference_timezone' => 'Europe/Moscow',
            'first_name' => 'Милана',
            'last_name' => 'Проценко',
            'middle_name' => 'Сергеевна',
            'gender' => GenderType::FEMALE,
            'login' => 'operator',
            'password' => 'operator',
            'role' => ['ROLE_OPERATOR'],
            'uuid' => '84b09416-a88a-11ec-ac94-0242ac1e0002',
            'pbx_configurations' => [
                'host' => 'callcenter-1.ast.prod.rk-env.ru',
                'port' => 8089,
                'login' => '1558',
                'password' => 'e9527c26be26339cafb3b31886835ce0',
                'schema' => 'wss',
                'rtc_configuration' => null,
            ],
        ],
    ];

    public function load(ObjectManager $manager)
    {
        foreach (self::$users as $item) {
            $user = new User(
                organization: $this->getReference(OrganizationFixtures::$ORGANIZATION_REFERENCE)
            );
            $user->setFirstName($item['first_name']);
            $user->setLastName($item['last_name']);
            $user->setMiddleName($item['middle_name']);
            $user->setGender($item['gender']);
            $user->setLogin($item['login']);
            $user->setPassword(password_hash($item['password'], PASSWORD_BCRYPT));
            $user->setRoles($item['role']);

            $user->setCountry($this->getReference($item['reference_country']));
            $user->setTimezone($this->getReference($item['reference_timezone']));
            $user->setProject($this->getReference(ProjectFixtures::$PROJECT_REFERENCE));

            if (isset($item['pbx_configurations'])) {
                $PBXConfiguration = new UserPBXConfig($user);
                $PBXConfiguration->setServer($item['pbx_configurations']['host']);
                $PBXConfiguration->setLogin($item['pbx_configurations']['login']);
                $PBXConfiguration->setPassword($item['pbx_configurations']['password']);
                $PBXConfiguration->setSchema($item['pbx_configurations']['schema']);
                $PBXConfiguration->setPort($item['pbx_configurations']['port']);
                $PBXConfiguration->setUser($user);

                $manager->persist($PBXConfiguration);

                $user->setPbxConfig($PBXConfiguration);

                $rtcConfiguration = new stdClass();
                $rtcConfiguration->bundle_policy = 'balanced';
                $rtcConfiguration->ice_candidate_pool_size = 0;
                $rtcConfiguration->ice_transport_policy = 'all';
                $rtcConfiguration->rtcp_mux_policy = null;
                $rtcConfiguration->certificates = [];
                $rtcConfiguration->candidate_ready_timeout = 0;
                $rtcConfiguration->ice_servers = [];

                $PBXConfiguration->setRtcConfiguration($rtcConfiguration);
            }

            $this->setReference($item['reference'], $user);

            $manager->persist($user);
        }

        $manager->flush();
    }

    /**
     * @return string[]
     */
    public function getDependencies(): array
    {
        return [
            OrganizationFixtures::class,
            TimeZonesFixtures::class,
            CountryFixtures::class,
            ProjectFixtures::class,
        ];
    }
}
