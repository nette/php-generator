<?php declare(strict_types=1);

/**
 * This file is part of the Nette Framework (https://nette.org)
 * Copyright (c) 2004 David Grudl (https://davidgrudl.com)
 */

namespace Nette\PhpGenerator;

use Nette;
use function count, is_string, ord, strlen;


/**
 * @internal
 */
final class Helpers
{
	use Nette\StaticClass;

	public const ReIdentifier = '[a-zA-Z_\x80-\xff][a-zA-Z0-9_\x80-\xff]*';

	/** 1 = needs a leading slash to be a name, 2 = cannot be a class name, 3 = both */
	public const Keywords = [
		// class keywords
		'bool' => 2, 'false' => 2, 'float' => 2, 'int' => 2, 'iterable' => 2, 'mixed' => 2, 'never' => 2, 'null' => 2,
		'object' => 2, 'parent' => 2, 'self' => 2, 'string' => 2, 'true' => 2, 'void' => 2,

		// PHP keywords
		'__halt_compiler' => 1, 'abstract' => 1, 'and' => 1, 'array' => 1, 'as' => 1, 'break' => 1, 'callable' => 1,
		'case' => 1, 'catch' => 1, 'class' => 1, 'clone' => 1, 'const' => 1, 'continue' => 1, 'declare' => 1, 'default' => 1,
		'die' => 1, 'do' => 1, 'echo' => 1, 'else' => 1, 'elseif' => 1, 'empty' => 1, 'enddeclare' => 1, 'endfor' => 1,
		'endforeach' => 1, 'endif' => 1, 'endswitch' => 1, 'endwhile' => 1, 'eval' => 1, 'exit' => 1, 'extends' => 1,
		'final' => 1, 'finally' => 1, 'fn' => 1, 'for' => 1, 'foreach' => 1, 'function' => 1, 'global' => 1, 'goto' => 1,
		'if' => 1, 'implements' => 1, 'include' => 1, 'include_once' => 1, 'instanceof' => 1, 'insteadof' => 1,
		'interface' => 1, 'isset' => 1, 'list' => 1, 'match' => 1, 'namespace' => 1, 'new' => 1, 'or' => 1, 'print' => 1,
		'private' => 1, 'protected' => 1, 'public' => 1, 'readonly' => 1, 'require' => 1, 'require_once' => 1, 'return' => 1,
		'static' => 3, 'switch' => 1, 'throw' => 1, 'trait' => 1, 'try' => 1, 'unset' => 1, 'use' => 1, 'var' => 1,
		'while' => 1, 'xor' => 1, 'yield' => 1, '__class__' => 1, '__dir__' => 1, '__file__' => 1, '__function__' => 1,
		'__line__' => 1, '__method__' => 1, '__namespace__' => 1, '__property__' => 1, '__trait__' => 1,
	];

	#[\Deprecated(since: '3.6.7')]
	public const
		PHP_IDENT = self::ReIdentifier,
		KEYWORDS = self::Keywords;


	public static function formatDocComment(string $content, bool $forceMultiLine = false): string
	{
		$multiLine = $forceMultiLine || str_contains($content, "\n");
		$s = trim($multiLine ? Nette\Utils\Strings::normalize($content) : $content);
		$s = str_replace('*/', '* /', $s); // after normalization, which can join * and /
		if ($s === '') {
			return '';
		} elseif ($multiLine) {
			$s = str_replace("\n", "\n * ", "/**\n$s") . "\n */";
			return Nette\Utils\Strings::normalize($s) . "\n";
		} else {
			return "/** $s */\n";
		}
	}


	/** @param  PhpNamespace::Name*  $of */
	public static function tagName(string $name, string $of = PhpNamespace::NameNormal): string
	{
		return isset(self::Keywords[strtolower($name)])
			? $name
			: "/*($of*/$name";
	}


	public static function simplifyTaggedNames(string $code, ?PhpNamespace $namespace): string
	{
		if (!str_contains($code, '/*(')) {
			return $code;
		}

		$tokens = \PhpToken::tokenize('<?php ' . $code); // the same text in a string is not a tag
		$res = '';
		for ($i = 1; $i < count($tokens); $i++) {
			if (
				$tokens[$i]->is(T_COMMENT)
				&& preg_match('~^/\*\(([ncf])\*/$~D', $tokens[$i]->text, $m)
				&& ($tokens[$i + 1] ?? null)?->is([T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED])
			) {
				$name = $tokens[++$i]->text;
				$res .= $namespace ? $namespace->simplifyName($name, $m[1]) : $name;
			} else {
				$res .= $tokens[$i]->text;
			}
		}

		return $res;
	}


	public static function unformatDocComment(string $comment): string
	{
		return preg_replace('#^\s*\* ?#m', '', trim(trim(trim($comment), '/*')));
	}


	/**
	 * Indents PHP code and converts tabs in its indentation.
	 */
	public static function indent(string $code, string $chars, int $level = 1): string
	{
		return self::changeIndentation($code, fn($indent, $heredoc) => str_repeat($chars, $level) . match (true) {
			!$heredoc => str_replace("\t", $chars, $indent),
			strspn($indent, $chars) === strlen($indent) => $indent,
			default => str_repeat($chars, intdiv(strlen(self::tabsToSpaces($indent)), 4)), // tabs and spaces cannot be mixed
		});
	}


	public static function unindent(string $s, int $level = 1): string
	{
		return $level
			? self::changeIndentation($s, fn($indent) => Nette\Utils\Strings::replace($indent, '#^(\t| {4}){1,' . $level . '}#'))
			: $s;
	}


	/**
	 * Removes whitespace at the ends of lines of PHP code, unless they are inside a string or HTML.
	 */
	public static function trimLines(string $code): string
	{
		if (!preg_match('#[\t ]$#m', $code)) {
			return $code;
		}

		$content = self::findContentLines($code);
		$lines = explode("\n", $code);
		foreach ($lines as $i => $line) {
			if (!isset($content[$i + 1])) {
				$lines[$i] = rtrim($line, "\t ");
			}
		}

		return implode("\n", $lines);
	}


	/**
	 * Changes indentation of lines of PHP code, except for those that start inside a quoted string or HTML.
	 * @param  \Closure(string $indent, bool $heredoc): string  $callback
	 */
	private static function changeIndentation(string $code, \Closure $callback): string
	{
		$content = self::findContentLines($code);
		$lines = explode("\n", $code);
		foreach ($lines as $i => $line) {
			$indent = $content[$i] ?? substr($line, 0, strspn($line, "\t "));
			if ($line === '' || $indent === false) {
				continue;
			} elseif (str_starts_with($line, $indent)) {
				$lines[$i] = $callback($indent, isset($content[$i])) . substr($line, strlen($indent));
			} elseif (str_starts_with($indent, $line)) { // blank line of HEREDOC may be shorter than its indentation
				$lines[$i] = '';
			}
		}

		return implode("\n", $lines);
	}


	/**
	 * Finds lines of PHP code that start inside a string or HTML.
	 * @return array<int, string|false>  indentation of the whole HEREDOC or NOWDOC, false for others
	 */
	private static function findContentLines(string $code): array
	{
		// tokenization takes a lot of memory; a string over more lines leaves a quote unclosed on its line,
		// unless its interpolation contains other quotes
		$pattern = <<<'X'
			~
				<<< | \?> | \{\$ | \$\{ |
				^ (?> [^\n]*? \*/ ) [^'"\n]*+ ['"] |
				^ (?! (?: [^'"`\n]++ | ' (?: [^'\\\n]++ | \\[^\n] )*+ ' | " (?: [^"\\\n]++ | \\[^\n] )*+ " )*+ $ )
			~xm
			X;
		if (preg_match($pattern, $code) === 0) {
			return [];
		}

		$res = [];
		$stack = []; // [token id, line] of opened strings and braces
		foreach (\PhpToken::tokenize("<?php $code\n") as $token) { // closing label is not recognized at the very end
			[$opened, $line] = end($stack) ?: [null, 0];
			if ($token->is(T_END_HEREDOC)) {
				array_pop($stack);
				$res += array_fill($line, $token->line - $line, substr($token->text, 0, strspn($token->text, "\t ")));

			} elseif ($token->is(ord('}')) || ($token->id === $opened && $token->is([ord('"'), ord('`')]))) {
				array_pop($stack);

			} elseif ($token->is([T_START_HEREDOC, ord('"'), ord('`'), ord('{'), T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES])) {
				$stack[] = [$token->id, $token->line];

			} elseif (
				$token->is([T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE, T_CLOSE_TAG, T_INLINE_HTML])
				&& !($opened === T_START_HEREDOC && $token->is(T_ENCAPSED_AND_WHITESPACE))
			) {
				$res += array_fill($token->line, substr_count($token->text, "\n"), false);
			}
		}

		return $res;
	}


	public static function isIdentifier(mixed $value): bool
	{
		return is_string($value) && preg_match('#^' . self::ReIdentifier . '$#D', $value);
	}


	public static function isNamespaceIdentifier(mixed $value, bool $allowLeadingSlash = false): bool
	{
		$re = '#^' . ($allowLeadingSlash ? '\\\?' : '') . self::ReIdentifier . '(\\\\' . self::ReIdentifier . ')*$#D';
		return is_string($value) && preg_match($re, $value);
	}


	/**
	 * Checks whether the name is a reserved word. With a leading slash, only words that cannot be a class name are.
	 * @param  PhpNamespace::Name*  $of
	 */
	public static function isKeyword(string $name, string $of = PhpNamespace::NameNormal): bool
	{
		$type = self::Keywords[strtolower(ltrim($name, '\\'))] ?? 0;
		return (($type & 1) && $name[0] !== '\\')
			|| (($type & 2) && $of === PhpNamespace::NameNormal);
	}


	public static function extractNamespace(string $name): string
	{
		return ($pos = strrpos($name, '\\')) ? substr($name, 0, $pos) : '';
	}


	public static function extractShortName(string $name): string
	{
		return ($pos = strrpos($name, '\\')) === false
			? $name
			: substr($name, $pos + 1);
	}


	public static function tabsToSpaces(string $s, int $count = 4): string
	{
		return str_replace("\t", str_repeat(' ', $count), $s);
	}


	/**
	 * @param  class-string  $class
	 * @param  mixed[]  $props
	 * @internal
	 */
	public static function createObject(string $class, array $props): object
	{
		return Dumper::createObject($class, $props);
	}


	/** @internal */
	public static function createType(Nette\Utils\Type|string|null $type): ?Nette\Utils\Type
	{
		return match (true) {
			$type === null, $type === '' => null,
			is_string($type) => Nette\Utils\Type::fromString($type),
			default => $type,
		};
	}


	/**
	 * Adds or removes null from a type. Null cannot be removed from 'null' or 'mixed', they stay as they are.
	 * @internal
	 */
	public static function nullableType(Nette\Utils\Type $type, bool $nullable = true): Nette\Utils\Type
	{
		if ($nullable) {
			return $type->with('null');
		} elseif (!$type->isUnion()) {
			return $type;
		}

		$types = array_filter($type->getTypes(), fn($t) => strcasecmp((string) $t, 'null') !== 0);
		return Nette\Utils\Type::fromString(implode('|', array_map(
			fn($t) => $t->isIntersection() && count($types) > 1 ? "($t)" : (string) $t,
			$types,
		)));
	}


	/**
	 * Validates a type declaration. Strips the leading '?' and sets $nullable=true for nullable shorthand.
	 * Returns null for empty/null types.
	 */
	#[\Deprecated('use Nette\Utils\Type::fromString()')]
	public static function validateType(?string $type, bool &$nullable = false): ?string
	{
		if ($type === '' || $type === null) {
			return null;
		} elseif (!Nette\Utils\Validators::isTypeDeclaration($type)) {
			throw new Nette\InvalidArgumentException("Value '$type' is not valid type.");
		}

		if ($type[0] === '?') {
			$nullable = true;
			return substr($type, 1);
		}

		return $type;
	}
}
