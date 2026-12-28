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

	public const Keywords = [
		// class keywords
		'bool' => 1, 'false' => 1, 'float' => 1, 'int' => 1, 'iterable' => 1, 'mixed' => 1, 'never' => 1, 'null' => 1,
		'object' => 1, 'parent' => 1, 'self' => 1, 'string' => 1, 'true' => 1, 'void' => 1,

		// PHP keywords
		'__halt_compiler' => 1, 'abstract' => 1, 'and' => 1, 'array' => 1, 'as' => 1, 'break' => 1, 'callable' => 1,
		'case' => 1, 'catch' => 1, 'class' => 1, 'clone' => 1, 'const' => 1, 'continue' => 1, 'declare' => 1, 'default' => 1,
		'die' => 1, 'do' => 1, 'echo' => 1, 'else' => 1, 'elseif' => 1, 'empty' => 1, 'enddeclare' => 1, 'endfor' => 1,
		'endforeach' => 1, 'endif' => 1, 'endswitch' => 1, 'endwhile' => 1, 'eval' => 1, 'exit' => 1, 'extends' => 1,
		'final' => 1, 'finally' => 1, 'fn' => 1, 'for' => 1, 'foreach' => 1, 'function' => 1, 'global' => 1, 'goto' => 1,
		'if' => 1, 'implements' => 1, 'include' => 1, 'include_once' => 1, 'instanceof' => 1, 'insteadof' => 1,
		'interface' => 1, 'isset' => 1, 'list' => 1, 'match' => 1, 'namespace' => 1, 'new' => 1, 'or' => 1, 'print' => 1,
		'private' => 1, 'protected' => 1, 'public' => 1, 'readonly' => 1, 'require' => 1, 'require_once' => 1, 'return' => 1,
		'static' => 1, 'switch' => 1, 'throw' => 1, 'trait' => 1, 'try' => 1, 'unset' => 1, 'use' => 1, 'var' => 1,
		'while' => 1, 'xor' => 1, 'yield' => 1, '__CLASS__' => 1, '__DIR__' => 1, '__FILE__' => 1, '__FUNCTION__' => 1,
		'__LINE__' => 1, '__METHOD__' => 1, '__NAMESPACE__' => 1, '__PROPERTY__' => 1, '__TRAIT__' => 1,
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
			if ($line !== '' && $indent !== false && str_starts_with($line, $indent)) {
				$lines[$i] = $callback($indent, isset($content[$i])) . substr($line, strlen($indent));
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
		// tokenization takes a lot of memory; a string over more lines leaves a quote unclosed on its line
		$pattern = <<<'X'
			~
				<<< | \?> |
				^ (?> [^\n]*? \*/ ) [^'"\n]*+ ['"] |
				^ (?! (?: [^'"`\n]++ | ' (?: [^'\\\n]++ | \\[^\n] )*+ ' | " (?: [^"\\\n]++ | \\[^\n] )*+ " )*+ $ )
			~xm
			X;
		if (preg_match($pattern, $code) === 0) {
			return [];
		}

		$res = [];
		$heredocs = []; // [line of the opening label, is inside a quoted string?]
		foreach (\PhpToken::tokenize("<?php $code\n") as $token) { // closing label is not recognized at the very end
			$last = array_key_last($heredocs);
			if ($token->is(T_START_HEREDOC)) {
				$heredocs[] = [$token->line, false];

			} elseif ($last !== null && $token->is(T_END_HEREDOC)) {
				$line = $heredocs[$last][0];
				unset($heredocs[$last]);
				$res += array_fill($line, $token->line - $line, substr($token->text, 0, strspn($token->text, "\t ")));

			} elseif ($last !== null && $token->is([ord('"'), ord('`')])) {
				$heredocs[$last][1] = !$heredocs[$last][1];

			} elseif (
				$token->is([T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE, T_CLOSE_TAG, T_INLINE_HTML])
				&& ($last === null || $heredocs[$last][1] || !$token->is(T_ENCAPSED_AND_WHITESPACE))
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


	/**
	 * Validates a type declaration. Strips the leading '?' and sets $nullable=true for nullable shorthand.
	 * Returns null for empty/null types.
	 */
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
