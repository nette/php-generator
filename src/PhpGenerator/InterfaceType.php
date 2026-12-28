<?php declare(strict_types=1);

/**
 * This file is part of the Nette Framework (https://nette.org)
 * Copyright (c) 2004 David Grudl (https://davidgrudl.com)
 */

namespace Nette\PhpGenerator;

use Nette;


/**
 * Definition of an interface with properties, methods and constants.
 */
final class InterfaceType extends ClassLike
{
	use Traits\ConstantsAware;
	use Traits\MethodsAware;
	use Traits\PropertiesAware;

	/** @var list<string> */
	private array $extends = [];


	/** @param string|list<string>  $names */
	public function setExtends(string|array $names): static
	{
		$names = (array) $names;
		$this->validateNames($names);
		$this->extends = $names;
		return $this;
	}


	/** @return list<string> */
	public function getExtends(): array
	{
		return $this->extends;
	}


	/**
	 * Adds a parent interface.
	 */
	public function addExtend(string $name): static
	{
		$this->validateNames([$name]);
		$this->extends[] = $name;
		return $this;
	}


	/**
	 * Adds a member to the interface.
	 * @throws Nette\InvalidStateException if the member already exists and $overwrite is false
	 */
	public function addMember(Method|Constant|Property $member, bool $overwrite = false): static
	{
		$name = $member->getName();
		[$type, $n] = match (true) {
			$member instanceof Constant => ['consts', $name],
			$member instanceof Method => ['methods', strtolower($name)],
			$member instanceof Property => ['properties', $name],
		};
		if (!$overwrite && isset($this->$type[$n])) {
			throw new Nette\InvalidStateException("Cannot add member '$name', because it already exists.");
		}
		$this->$type[$n] = $member;
		return $this;
	}


	/** @throws Nette\InvalidStateException */
	public function validate(): void
	{
		foreach ($this->consts as $const) {
			if (!$const->isPublic()) {
				throw new Nette\InvalidStateException("Constant {$this->getName()}::{$const->getName()}: Interface cannot have non-public constants.");
			}
		}

		foreach ($this->getProperties() as $property) {
			if ($property->isInitialized()) {
				throw new Nette\InvalidStateException("Property {$this->getName()}::\${$property->getName()}: Interface cannot have initialized properties.");
			} elseif (!$property->getHooks()) {
				throw new Nette\InvalidStateException("Property {$this->getName()}::\${$property->getName()}: Interface cannot have properties without hooks.");
			} elseif (!$property->isPublic()) {
				throw new Nette\InvalidStateException("Property {$this->getName()}::\${$property->getName()}: Interface cannot have non-public properties.");
			} elseif ($property->isFinal()) {
				throw new Nette\InvalidStateException("Property {$this->getName()}::\${$property->getName()}: Interface cannot have final properties.");
			}
		}

		foreach ($this->methods as $method) {
			if (!$method->isPublic()) {
				throw new Nette\InvalidStateException("Method {$this->getName()}::{$method->getName()}(): Interface cannot have non-public methods.");
			} elseif ($method->isFinal()) {
				throw new Nette\InvalidStateException("Method {$this->getName()}::{$method->getName()}(): Interface cannot have final methods.");
			}
		}
	}


	public function __clone(): void
	{
		parent::__clone();
		$this->consts = array_map(fn(Constant $c) => clone $c, $this->consts);
		$this->methods = array_map(fn(Method $m) => clone $m, $this->methods);
		$this->properties = array_map(fn(Property $p) => clone $p, $this->properties);
	}
}
