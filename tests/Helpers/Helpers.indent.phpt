<?php declare(strict_types=1);

/**
 * Test: Nette\PhpGenerator\Helpers::indent(), unindent() & trimLines() and the content of strings and HTML
 */

use Nette\PhpGenerator\Helpers;
use Tester\Assert;

require __DIR__ . '/../bootstrap.php';


test('indenting code', function () {
	Assert::same('', Helpers::indent('', '  '));
	Assert::same("  a;\n\n    b; //\tc\n", Helpers::indent("a;\n\n\tb; //\tc\n", '  '));
	Assert::same("  /*\n    a\n  */", Helpers::indent("/*\n\ta\n*/", '  '));
	Assert::same("    a;\n      b;", Helpers::indent("a;\n\tb;", '  ', 2));
	Assert::same("a;\n  b;", Helpers::indent("a;\n\tb;", '  ', 0));
});


test('quoted strings', function () {
	foreach ([
		"'\ta\n\n\tb \n'",
		"\"\ta\n\t{\$b['c']} \n\td\"",
		"\"\$a\n\t{\$b[\"c\n\$d\"]}\n\"",
		"`a\n\t\$b\n\tc`",
		"\"{\$a[\"b \n\tc\"]}\"",
		"\"\${a[\"b \n\tc\"]}\"",
	] as $string) {
		Assert::same("  $string;\n    d;", Helpers::indent("$string;\n\td;", '  '));
		Assert::same("$string;\nd;", Helpers::unindent("\t$string;\n\td;"));
		Assert::same("$string;\nd;", Helpers::trimLines("$string; \nd;\t"));
	}
});


test('HEREDOC and NOWDOC are indented as a whole', function () {
	Assert::same("\t<<<'X'\n\ta\tb \n\n\t\tc\n\tX;\n\td;", Helpers::indent("<<<'X'\na\tb \n\n\tc\nX;\nd;", "\t"));
	Assert::same("  <<<X\n    a\tb \$c\td\n\n    \t{\$e}\n    X", Helpers::indent("<<<X\n\ta\tb \$c\td\n\n\t\t{\$e}\n\tX", '  '));

	$nested = "<<<X\n\t{\$a[\"\tb\n\t\$c\"]}\t{\$d(<<<Y\n\t\t\te\n\t\tY)}\n\t\tX1\n\tX;";
	Assert::same("  <<<X\n    {\$a[\"\tb\n\t\$c\"]}\t{\$d(<<<Y\n      \te\n      Y)}\n    \tX1\n    X;", Helpers::indent($nested, '  '));

	$nested = "<<<X\n\t{\$a[\"{\$b[\"\$c\n\td\"]}\n\te\"]}\n\tX;";
	Assert::same("  <<<X\n    {\$a[\"{\$b[\"\$c\n\td\"]}\n\te\"]}\n    X;", Helpers::indent($nested, '  '));

	Assert::same("<<<'X'\n\ta\n\t\tb\n\tX;", Helpers::unindent("\t<<<'X'\n\t\ta\n\t\t\tb\n\t\tX;"));
	Assert::same("<<<'X'\na\n    b\nX;", Helpers::unindent("\t<<<'X'\n    a\n        b\n    X;", 2));
	Assert::same("<<<'X'\na \n\t\n\nX;", Helpers::trimLines("<<<'X'\na \n\t\n\nX; "));
});


test('blank lines of HEREDOC shorter than its indentation', function () {
	Assert::same("\t<<<X\n\t\ta\n\n\t\t \n\t\tX;", Helpers::indent("<<<X\n    a\n  \n     \n    X;", "\t"));
	Assert::same("  <<<X\n      a\n\n      X;", Helpers::indent("<<<X\n\t\ta\n\t\n\t\tX;", '  '));
	Assert::same("<<<X\n\ta\n\n\tX;", Helpers::unindent("\t<<<X\n\t\ta\n\t\n\t\tX;"));
});


test('tabs and spaces are not mixed in HEREDOC', function () {
	Assert::same("\t<<<X\n\t\ta\n\t\t    b\n\t\tX;", Helpers::indent("<<<X\n    a\n        b\n    X;", "\t"));
	Assert::same("\t<<<X\n\ta\n\tX;", Helpers::indent("<<<X\n  a\n  X;", "\t"));
	Assert::same("    <<<X\n      a\n      X;", Helpers::indent("<<<X\n  a\n  X;", '    '));

	$code = Helpers::indent("<<<X\n\t\ta\n\t\tX;", '  ');
	Assert::same("  <<<X\n      a\n      X;", $code);
	Assert::same("    <<<X\n        a\n        X;", Helpers::indent($code, '  '));
});


test('HTML', function () {
	Assert::same("  a ?>\n\tb \n\t<?php\n  c;", Helpers::indent("a ?>\n\tb \n\t<?php\nc;", '  '));
	Assert::same("  ?>\n<?php\n  c;", Helpers::indent("?>\n<?php\nc;", '  '));
	Assert::same("a ?>\n\tb \n\t<?php\nc;", Helpers::unindent("\ta ?>\n\tb \n\t<?php\n\tc;"));
	Assert::same("a ?>\n\tb \n\t<?php\nc;", Helpers::trimLines("a ?>\n\tb \n\t<?php \nc; "));
});


test('trimming code', function () {
	Assert::same("a;\n\n// b\n\tc;", Helpers::trimLines("a; \t\n\t\n// b \n\tc;\t"));
});


test('unfinished code', function () {
	foreach (['"a', "'a", "<<<X\na", "<<<X\na \"\n\$b", 'X;"', '?>', '/* a'] as $code) {
		Assert::same($code, Helpers::unindent(Helpers::indent($code, "\t")));
	}
});


test('long input', function () {
	foreach (["'\t\n',", "\"\t\$a\n\",", "<<<X\n\t\$a\n\tX,\n", "?>\t\n<?php\n", "'", '"', "\n"] as $fragment) {
		$code = str_repeat($fragment, 10_000);
		Assert::same($code, Helpers::unindent(Helpers::indent($code, "\t")));
	}
});
