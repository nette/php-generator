<?php declare(strict_types=1);

/**
 * This file is part of the Nette Framework (https://nette.org)
 * Copyright (c) 2004 David Grudl (https://davidgrudl.com)
 */

namespace Nette\PhpGenerator\Traits;

use Nette;
use Nette\PhpGenerator\Method;


/**
 * @internal
 */
trait MethodsAware
{
	/** @var array<string, Method> */
	private array $methods = [];


	/**
	 * Replaces all methods.
	 * @param list<Method>  $methods
	 */
	public function setMethods(array $methods): static
	{
		(function (Method ...$methods) {})(...$methods);
		$this->methods = [];
		foreach ($methods as $m) {
			$this->methods[strtolower($m->getName())] = $m;
		}

		return $this;
	}


	/** @return array<string, Method> */
	public function getMethods(): array
	{
		$res = [];
		foreach ($this->methods as $m) {
			$res[$m->getName()] = $m;
		}

		return $res;
	}


	public function getMethod(string $name): Method
	{
		return $this->methods[strtolower($name)] ?? throw new Nette\InvalidArgumentException("Method '$name' not found.");
	}


	/**
	 * Adds a method.
	 * @throws Nette\InvalidStateException if the method already exists and $overwrite is false
	 */
	public function addMethod(string $name, bool $overwrite = false): Method
	{
		$lower = strtolower($name);
		if (!$overwrite && isset($this->methods[$lower])) {
			throw new Nette\InvalidStateException("Cannot add method '$name', because it already exists.");
		}
		$method = new Method($name);
		if (!$this->isInterface()) {
			$method->setPublic();
		}

		return $this->methods[$lower] = $method;
	}


	public function removeMethod(string $name): static
	{
		unset($this->methods[strtolower($name)]);
		return $this;
	}


	public function hasMethod(string $name): bool
	{
		return isset($this->methods[strtolower($name)]);
	}


	/** @throws Nette\InvalidStateException */
	private function validateMethods(): void
	{
		foreach ($this->methods as $method) {
			if ($method->isAbstract() && $method->isPrivate()) { // allowed only in traits
				throw new Nette\InvalidStateException("Method {$method->getName()}() cannot be abstract and private at the same time.");
			}
		}
	}
}
