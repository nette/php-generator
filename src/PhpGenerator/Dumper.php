<?php declare(strict_types=1);

/**
 * This file is part of the Nette Framework (https://nette.org)
 * Copyright (c) 2004 David Grudl (https://davidgrudl.com)
 */

namespace Nette\PhpGenerator;

use Nette;
use function count, is_array, is_int, is_object, is_resource, is_string, strlen;


/**
 * Generates a PHP representation of a variable.
 */
final class Dumper
{
	private const IndentLength = 4;

	public int $maxDepth = 50;
	public int $wrapLength = 120;
	public string $indentation = "\t";
	public bool $customObjects = true;
	public bool $references = false;
	public DumpContext $context = DumpContext::Expression;

	/** @var array<string, int> */
	private array $refMap = [];


	/**
	 * Converts a value to its PHP code representation.
	 * @param  int  $column  current column for array wrapping decisions
	 */
	public function dump(mixed $var, int $column = 0): string
	{
		$refMap = $this->refMap; // dump() is re-entered via Literal::formatWith()
		$res = $this->dumpReferences($var)
			?? $this->dumpVar($var, column: $column);
		$this->refMap = $refMap;
		return $res;
	}


	/** @param  array<mixed[]|object>  $parents */
	private function dumpVar(mixed $var, array $parents = [], int $level = 0, int $column = 0): string
	{
		if ($var === null) {
			return 'null';

		} elseif (is_string($var)) {
			return $this->dumpString($var);

		} elseif (is_array($var)) {
			return $this->dumpArray($var, $parents, $level, $column);

		} elseif ($var instanceof Literal) {
			return $this->dumpLiteral($var, $level);

		} elseif (is_object($var)) {
			return $this->dumpObject($var, $parents, $level, $column);

		} elseif (is_resource($var)) {
			throw new Nette\InvalidStateException('Cannot dump value of type resource.');

		} else {
			return var_export($var, return: true);
		}
	}


	private function dumpString(string $s): string
	{
		$special = [
			"\r" => '\r',
			"\n" => '\n',
			"\t" => '\t',
			"\e" => '\e',
			'\\' => '\\\\',
		];

		$utf8 = preg_match('##u', $s);
		$escaped = preg_replace_callback(
			$utf8 ? '#[\p{C}\\\]#u' : '#[\x00-\x1F\x7F-\xFF\\\]#',
			fn($m) => $special[$m[0]] ?? (strlen($m[0]) === 1
				? '\x' . str_pad(strtoupper(dechex(ord($m[0]))), 2, '0', STR_PAD_LEFT)
				: '\u{' . strtoupper(ltrim(dechex(self::utf8Ord($m[0])), '0')) . '}'),
			$s,
		);
		$escaped = str_replace(['/*(n*/', '/*(f*/', '/*(c*/'], ['/\x2A(n*/', '/\x2A(f*/', '/\x2A(c*/'], $escaped); // tags of Helpers::tagName()
		return $s === str_replace('\\\\', '\\', $escaped)
			? "'" . preg_replace('#\'|\\\(?=[\'\\\]|$)#D', '\\\$0', $s) . "'"
			: '"' . addcslashes($escaped, '"$') . '"';
	}


	private static function utf8Ord(string $c): int
	{
		$ord0 = ord($c[0]);
		return match (true) {
			$ord0 < 0x80 => $ord0,
			$ord0 < 0xE0 => ($ord0 << 6) + ord($c[1]) - 0x3080,
			$ord0 < 0xF0 => ($ord0 << 12) + (ord($c[1]) << 6) + ord($c[2]) - 0xE2080,
			default => ($ord0 << 18) + (ord($c[1]) << 12) + (ord($c[2]) << 6) + ord($c[3]) - 0x3C82080,
		};
	}


	/**
	 * @param  mixed[]  $var
	 * @param  array<mixed[]|object>  $parents
	 */
	private function dumpArray(array $var, array $parents, int $level, int $column): string
	{
		if (empty($var)) {
			return '[]';

		} elseif ($level > $this->maxDepth || (!$this->references && in_array($var, $parents, true))) {
			throw new Nette\InvalidStateException('Nesting level too deep or recursive dependency.');
		}

		$parents[] = $var;
		$hideKeys = is_int(($keys = array_keys($var))[0]) && $keys === range($keys[0], $keys[0] + count($var) - 1);
		$pairs = [];

		foreach ($var as $k => $v) {
			$keyPart = $hideKeys && ($k !== $keys[0] || $k === 0)
				? ''
				: $this->dumpVar($k) . ' => ';

			$isRef = $this->references
				&& ($refId = (\ReflectionReference::fromArrayElement($var, $k))?->getId())
				&& isset($this->refMap[$refId]);
			$pairs[] = $keyPart . ($isRef
				? '&$r[' . $this->refMap[$refId] . ']'
				: $this->dumpVar($v, $parents, $level + 1, strlen($keyPart) + 1)); // 1 = comma after item
		}

		$line = '[' . implode(', ', $pairs) . ']';
		$space = str_repeat($this->indentation, $level);
		return !str_contains($line, "\n") && $level * self::IndentLength + $column + strlen($line) <= $this->wrapLength
			? $line
			: "[\n$space" . $this->indentation . implode(",\n$space" . $this->indentation, $pairs) . ",\n$space]";
	}


	/** @param  array<mixed[]|object>  $parents */
	private function dumpObject(object $var, array $parents, int $level, int $column): string
	{
		if ($level > $this->maxDepth || in_array($var, $parents, true)) {
			throw new Nette\InvalidStateException('Nesting level too deep or recursive dependency.');
		} elseif (new \ReflectionObject($var)->isAnonymous()) {
			throw new Nette\InvalidStateException('Cannot dump an instance of an anonymous class.');
		}

		$class = $var::class;
		$parents[] = $var;

		if ($class === \stdClass::class) {
			if (!in_array($this->context, [DumpContext::Expression, DumpContext::Parameter, DumpContext::Attribute], true)) {
				throw new Nette\InvalidStateException("Cannot dump object of type $class in {$this->context->name} context.");
			}

			$var = get_mangled_object_vars($var);
			return '(object) ' . $this->dumpArray($var, $parents, $level, $column + 10);

		} elseif ($class === \DateTime::class || $class === \DateTimeImmutable::class) {
			if (!in_array($this->context, [DumpContext::Expression, DumpContext::Parameter, DumpContext::Attribute], true)) {
				throw new Nette\InvalidStateException("Cannot dump object of type $class in {$this->context->name} context.");
			}
			assert($var instanceof \DateTimeInterface);
			return $this->format(
				"new \\$class(?, new \\DateTimeZone(?))",
				$var->format('Y-m-d H:i:s.u'),
				$var->getTimezone()->getName(),
			);

		} elseif ($var instanceof \UnitEnum) {
			return '\\' . $var::class . '::' . $var->name;

		} elseif ($var instanceof \Closure) {
			$inner = Nette\Utils\Callback::unwrap($var);
			if (is_callable($inner) && Nette\Utils\Callback::isStatic($inner)) {
				return implode('::', (array) $inner) . '(...)';
			}

			throw new Nette\InvalidStateException('Cannot dump object of type Closure.');

		} elseif ($this->customObjects) {
			if ($this->context !== DumpContext::Expression) {
				throw new Nette\InvalidStateException("Cannot dump object of type $class in {$this->context->name} context.");
			}
			return $this->dumpCustomObject($var, $parents, $level);

		} else {
			throw new Nette\InvalidStateException("Cannot dump object of type $class.");
		}
	}


	/** @param  array<mixed[]|object>  $parents */
	private function dumpCustomObject(object $var, array $parents, int $level): string
	{
		$class = $var::class;
		$space = str_repeat($this->indentation, $level);
		$out = "\n";

		if (method_exists($var, '__serialize')) {
			$arr = $var->__serialize();
		} else {
			$arr = get_mangled_object_vars($var);
			if (method_exists($var, '__sleep')) {
				foreach ($var->__sleep() as $v) {
					$props[$v] = $props["\x00*\x00$v"] = $props["\x00$class\x00$v"] = true;
				}
			}
		}

		foreach ($arr as $k => $v) {
			if (!isset($props) || isset($props[$k])) {
				$out .= $space . $this->indentation
					. ($keyPart = $this->dumpVar($k) . ' => ')
					. $this->dumpVar($v, $parents, $level + 1, strlen($keyPart))
					. ",\n";
			}
		}

		return '\\' . self::class . "::createObject(\\$class::class, [$out$space])";
	}


	private function dumpLiteral(Literal $var, int $level): string
	{
		$s = $var->formatWith($this);
		$s = str_replace(["\r\n", "\r"], "\n", $s);
		$s = Nette\Utils\Strings::indent(trim($s), $level, $this->indentation);
		return ltrim($s, $this->indentation);
	}


	private function dumpReferences(mixed $var): ?string
	{
		$this->refMap = $refs = [];
		if (!$this->references || !is_array($var)) {
			return null;
		}

		$this->collectReferences($var, $refs);
		$refs = array_filter($refs, fn($ref) => $ref[0] >= 2);
		if (!$refs) {
			return null;
		} elseif ($this->context !== DumpContext::Expression) {
			throw new Nette\InvalidStateException("Cannot dump references in {$this->context->name} context.");
		}

		$n = 0;
		foreach ($refs as $refId => $_) {
			$this->refMap[$refId] = ++$n;
		}

		$preamble = '';
		foreach ($this->refMap as $refId => $n) {
			$preamble .= '$r[' . $n . '] = ' . $this->dumpVar($refs[$refId][1]) . '; ';
		}

		return '(static function () { ' . $preamble . 'return ' . $this->dumpVar($var) . '; })()';
	}


	/**
	 * @param  mixed[]  $var
	 * @param  array<string, array{int, mixed}>  $refs
	 */
	private function collectReferences(array $var, array &$refs): void
	{
		foreach ($var as $k => $v) {
			$refId = (\ReflectionReference::fromArrayElement($var, $k))?->getId();
			if ($refId !== null) {
				$refs[$refId] ??= [0, $v];
				$refs[$refId][0]++;
			}

			if (is_array($v) && ($refId === null || $refs[$refId][0] === 1)) {
				$this->collectReferences($v, $refs);
			}
		}
	}


	/**
	 * Formats a PHP expression using placeholders.
	 * Supported placeholders: ? (value), \? (literal ?), $? (variable), ->? (property access),
	 * ::? (static access), ...? (spread array), ...?: (named spread), ?* (alias for ...?)
	 */
	public function format(string $statement, mixed ...$args): string
	{
		$tokens = preg_split('#(\.\.\.\?:?|\$\?|->\?|::\?|\\\\\?|\?\*|\?(?!\w))#', $statement, -1, PREG_SPLIT_DELIM_CAPTURE);
		$res = '';
		foreach ($tokens as $n => $token) {
			if ($n % 2 === 0) {
				$res .= $token;
			} elseif ($token === '\?') {
				$res .= '?';
			} elseif (!$args) {
				throw new Nette\InvalidArgumentException('Insufficient number of arguments.');
			} elseif ($token === '?') {
				$res .= $this->dump(array_shift($args), strlen($res) - strrpos($res, "\n"));
			} elseif ($token === '...?' || $token === '...?:' || $token === '?*') {
				$arg = array_shift($args);
				if (!is_array($arg)) {
					throw new Nette\InvalidArgumentException('Argument must be an array.');
				}

				$res .= $this->dumpArguments($arg, strlen($res) - strrpos($res, "\n"), $token === '...?:');

			} else { // $  ->  ::
				$arg = array_shift($args);
				if ($arg instanceof Literal || !Helpers::isIdentifier($arg)) {
					$arg = '{' . $this->dumpVar($arg) . '}';
				}

				$res .= substr($token, 0, -1) . $arg;
			}
		}

		if ($args) {
			throw new Nette\InvalidArgumentException('Insufficient number of placeholders.');
		}

		return $res;
	}


	/** @param  mixed[]  $args */
	private function dumpArguments(array $args, int $column, bool $named): string
	{
		$pairs = [];
		foreach ($args as $k => $v) {
			$name = match (true) {
				!$named || is_int($k) => '',
				Helpers::isIdentifier($k) => $k . ': ',
				default => throw new Nette\InvalidArgumentException("Value '$k' is not valid argument name."),
			};
			$pairs[] = $name . $this->dumpVar($v, [$args], 0, $column + strlen($name) + 1); // 1 = ) after args
		}

		$line = implode(', ', $pairs);
		return count($args) < 2 || (!str_contains($line, "\n") && $column + strlen($line) <= $this->wrapLength)
			? $line
			: "\n" . $this->indentation . implode(",\n" . $this->indentation, $pairs) . ",\n";
	}


	/**
	 * @param  class-string  $class
	 * @param  mixed[]  $props
	 * @internal
	 */
	public static function createObject(string $class, array $props): object
	{
		if (method_exists($class, '__unserialize')) {
			$obj = new \ReflectionClass($class)->newInstanceWithoutConstructor();
			$obj->__unserialize($props);
			return $obj;
		}
		return unserialize('O' . substr(serialize($class), 1, -1) . substr(serialize($props), 1));
	}
}
