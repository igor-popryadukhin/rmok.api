<?php


namespace Src\Normalizer;


use DateTime;
use Src\DBAL\RoleType;
use Src\Entity\UserRole;

/**
 * Реализуйте механизм для определения схемы в зависимости от роли
 * Class UserContextScheme
 *
 * @package Src\Normalizer
 */
class UserContextScheme implements ContextInterface
{
		private array $context;

		public function __construct(UserRole $role, $context = null)
		{
				// Основные аттрибуты
				$this->set("attributes", "id");
				$this->set("attributes", "login");
				$this->set("attributes", "email");
				$this->set("attributes", "firstName");
				$this->set("attributes", "lastName");
				$this->set("attributes", "middleName");
				$this->set("attributes", ["group" => ["id", "name"]]);
				$this->set("attributes", ["role" => ["id", "name", "attributes"]]);
				$this->set("attributes", ["organization" => ["id", "name"]]);
				$this->set("attributes", ["project" => ["id", "name", "comment"]]);
				$this->set("attributes", "userpic");
				$this->set("attributes", "createdAt");
				$this->set("attributes", "contactsCount");

				// Обратный вызов
				$this->set("callbacks", [
					"createdAt" => function ($inner) {
							if ($inner instanceof DateTime) {
									return $inner->getTimestamp();
							}
							return $inner;
					}
				]);

				// Возможно потребуется добавление аттрибутов
				switch ($role->getId()) {
						case RoleType::R_OPERATOR:
						{
								$this->set("attributes", "status");
						}
				}
		}


		public function getContext(): array
		{
				return $this->context;
		}

		public function set(string $name, $value)
		{
				if (is_array($value)) {
						foreach ($value as $key => $item) {
								$this->context[$name][$key] = $item;
						}
				} else {
						$this->context[$name][] = $value;
				}
		}
}