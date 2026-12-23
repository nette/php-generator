<?php declare(strict_types=1);

/**
 * This file is part of the Nette Framework (https://nette.org)
 * Copyright (c) 2004 David Grudl (https://davidgrudl.com)
 */

namespace Nette\PhpGenerator;

use Nette;


/**
 * Constants and helpers for PHP type declarations.
 */
class Type
{
	public const
		String = 'string',
		Int = 'int',
		Float = 'float',
		Bool = 'bool',
		Array = 'array',
		Object = 'object',
		Callable = 'callable',
		Iterable = 'iterable',
		Void = 'void',
		Never = 'never',
		Mixed = 'mixed',
		True = 'true',
		False = 'false',
		Null = 'null',
		Self = 'self',
		Parent = 'parent',
		Static = 'static';

	#[\Deprecated('use Type::String', since: '3.6.9')]
	public const STRING = self::String;

	#[\Deprecated('use Type::Int', since: '3.6.9')]
	public const INT = self::Int;

	#[\Deprecated('use Type::Float', since: '3.6.9')]
	public const FLOAT = self::Float;

	#[\Deprecated('use Type::Bool', since: '3.6.9')]
	public const BOOL = self::Bool;

	#[\Deprecated('use Type::Array', since: '3.6.9')]
	public const ARRAY = self::Array;

	#[\Deprecated('use Type::Object', since: '3.6.9')]
	public const OBJECT = self::Object;

	#[\Deprecated('use Type::Callable', since: '3.6.9')]
	public const CALLABLE = self::Callable;

	#[\Deprecated('use Type::Iterable', since: '3.6.9')]
	public const ITERABLE = self::Iterable;

	#[\Deprecated('use Type::Void', since: '3.6.9')]
	public const VOID = self::Void;

	#[\Deprecated('use Type::Never', since: '3.6.9')]
	public const NEVER = self::Never;

	#[\Deprecated('use Type::Mixed', since: '3.6.9')]
	public const MIXED = self::Mixed;

	#[\Deprecated('use Type::False', since: '3.6.9')]
	public const FALSE = self::False;

	#[\Deprecated('use Type::Null', since: '3.6.9')]
	public const NULL = self::Null;

	#[\Deprecated('use Type::Self', since: '3.6.9')]
	public const SELF = self::Self;

	#[\Deprecated('use Type::Parent', since: '3.6.9')]
	public const PARENT = self::Parent;

	#[\Deprecated('use Type::Static', since: '3.6.9')]
	public const STATIC = self::Static;


	/**
	 * Adds or removes the nullable modifier from a type. For union types, appends or removes |null.
	 */
	public static function nullable(string $type, bool $nullable = true): string
	{
		if (str_contains($type, '&') && !str_contains($type, '|')) {
			return $nullable
				? throw new Nette\InvalidArgumentException('Intersection types cannot be nullable.')
				: $type;
		}

		$nnType = preg_replace('#^\?|^null\||\|null(?=\||$)#i', '', $type);
		$nnType = preg_replace('#^\(([^()]+)\)$#', '$1', $nnType);
		$always = (bool) preg_match('#^(null|mixed)$#i', $nnType);
		return $nullable
			? match (true) {
				$always, $type !== $nnType => $type,
				str_contains($type, '|') => $type . '|null',
				default => '?' . $type,
			}
			: ($always ? throw new Nette\InvalidArgumentException("Type $type cannot be not nullable.") : $nnType);
	}


	public static function union(string ...$types): string
	{
		return implode('|', $types);
	}


	public static function intersection(string ...$types): string
	{
		return implode('&', $types);
	}
}
