<?php declare(strict_types=1);

/**
 * This file is part of the Nette Framework (https://nette.org)
 * Copyright (c) 2004 David Grudl (https://davidgrudl.com)
 */

namespace Nette\PhpGenerator;

use Nette;


/**
 * Definition of a PHP attribute.
 */
final class Attribute
{
	private readonly string $name;


	public function __construct(
		string $name,
		/** @var mixed[] */
		private readonly array $args,
	) {
		if (!Helpers::isNamespaceIdentifier($name, allowLeadingSlash: true)) {
			throw new Nette\InvalidArgumentException("Value '$name' is not valid attribute name.");
		}

		$this->name = ltrim($name, '\\');
	}


	public function getName(): string
	{
		return $this->name;
	}


	/** @return mixed[] */
	public function getArguments(): array
	{
		return $this->args;
	}
}
