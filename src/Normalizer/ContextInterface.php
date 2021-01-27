<?php


namespace Src\Normalizer;


interface ContextInterface
{
		public function set(string $name, $value);
		public function getContext(): array;
}