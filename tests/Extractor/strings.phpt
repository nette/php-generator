<?php declare(strict_types=1);

use Nette\PhpGenerator\{Extractor, PhpFile, Printer, PsrPrinter};
use Tester\Assert;

require __DIR__ . '/../bootstrap.php';


$extractor = new Extractor(<<<'XX'
	<?php
	function quoted()
	{
		$s = '
	a
		b"\'
			c
	';

		$d = "
	a
		b\"'
			c
	";

		$id = "
	a
		{$b}
			$c
	";
	}


	function heredoc()
	{
		$s1 = <<<DOC
	a
		{$b}
			$c
	DOC;

		$s2 = <<<DOC
		a
			{$b}
				$c x
		DOC;

		$s3 = <<<DOC
			a
				{$b}
					$c x
			DOC;

		$s4 = <<<DOC
		a
			{$b(<<<IN
	x  {$d("
		$x
	")}
	IN)}
			$c xx
			yy
		DOC;
	}


	function nowdoc()
	{
		$s1 = <<<'DOC'
	a
		b
			c 'q1' "q2"
	DOC;

		$s2 = <<<'DOC'
		a
			b
				c
		DOC;

		$s3 = <<<'DOC'
			a
				b
					c
			DOC;
	}

	XX);


Assert::match(
	<<<'XX'
		$s = '
		a
			b"\'
				c
		';

		$d = "
		a
			b\"'
				c
		";

		$id = "
		a
			{$b}
				$c
		";
		XX,
	$extractor->extractFunctionBody('quoted'),
);


Assert::match(
	<<<'XX'
		$s1 = <<<DOC
		a
			{$b}
				$c
		DOC;

		$s2 = <<<DOC
		a
			{$b}
				$c x
		DOC;

		$s3 = <<<DOC
			a
				{$b}
					$c x
			DOC;

		$s4 = <<<DOC
		a
			{$b(<<<IN
		x  {$d("
			$x
		")}
		IN)}
			$c xx
			yy
		DOC;
		XX,
	$extractor->extractFunctionBody('heredoc'),
);


Assert::match(
	<<<'XX'
		$s1 = <<<'DOC'
		a
			b
				c 'q1' "q2"
		DOC;

		$s2 = <<<'DOC'
		a
			b
				c
		DOC;

		$s3 = <<<'DOC'
			a
				b
					c
			DOC;
		XX,
	$extractor->extractFunctionBody('nowdoc'),
);


test('strings are left as they are written', function () {
	foreach ([
		"'a \$a {\$a} \\\\ \\' \" \\n\n\tb \n'",
		"\"a \\\$a \$a {\$a} \\\\ \\\" ' \\n \\x41 \\u{200B}\n\tb \n\"",
		"\"\\\n\\\\\n\\\t\$a\"",
	] as $string) {
		Assert::same(
			"return $string;",
			(new Extractor("<?php function foo() {\n\treturn $string;\n}"))->extractFunctionBody('foo'),
		);
	}
});


test('HEREDOC and NOWDOC keep their value whatever they are indented with', function () {
	$indentLines = fn(string $s, string $indent) => preg_replace('~^(?!$)~m', $indent, $s);
	$lines = "a \$a b\n\n  c {\$a}\n        d\n\\t \\\\ {\$f(\n  'e'\n)}\n\$a";
	$a = 'A';
	$f = strtoupper(...);

	foreach (['', '  ', '    ', '        ', '              ', "\t", "\t\t\t"] as $i => $indent) {
		$heredoc = "<<<X\n" . $indentLines("$lines\nX", $indent);
		$nowdoc = "<<<'X'\n" . $indentLines("$lines\nX", $indent);
		$last = "<<< \"X\"\n" . $indentLines("\$a b\nX", $indent);
		$code = "<?php
			class Doc$i
			{
				const Value = 'a' . $nowdoc;

				static function get(\$a, \$f)
				{
					return [$heredoc, $nowdoc, $last];
				}
			}
		";
		$expected = eval("return [$heredoc, $nowdoc, $last];");

		foreach (['Tabs' => new Printer, 'Spaces' => new PsrPrinter] as $suffix => $printer) {
			$class = "Doc$i$suffix";
			eval(substr($printer->printFile(PhpFile::fromCode(str_replace("Doc$i", $class, $code))), 5));
			Assert::same($expected, $class::get($a, $f));
			Assert::same('a' . $expected[1], $class::Value);
		}
	}
});
