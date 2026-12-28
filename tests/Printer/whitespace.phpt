<?php declare(strict_types=1);

/**
 * Test: Nette\PhpGenerator\Printer and whitespace in strings and HTML
 */

use Nette\PhpGenerator\{ClassType, Literal, PhpFile, Printer, PsrPrinter};
use Tester\Assert;

require __DIR__ . '/../bootstrap.php';


const Strings = [
	"'a\tb \n\n\tc \n'",
	"\"a\tb \n\n\t\$x \n\"",
	"<<<'X'\na\tb \n\n\tc \nX",
	"<<<X\n\ta\tb \n\n\t\t\$x \n\tX",
	"<<<X\n    a\n  \n      \n    \$x\n    X",
];

$expected = eval("\$x = 'x'; return [" . implode(', ', Strings) . '];');
$bracketed = new Printer;
$bracketed->indentation = '  ';
$printers = [new Printer, new PsrPrinter, $bracketed];


test('strings in bodies and values', function () use ($printers, $expected) {
	foreach ($printers as $i => $printer) {
		$file = new PhpFile;
		$file->addNamespace('');
		$file->addNamespace("Test$i")->setBracketedSyntax();
		$class = $file->addClass("Test$i\\Demo");
		$class->addConstant('Value', [[new Literal(Strings[0])], new Literal(Strings[2])]);
		$class->addMethod('get')
			->setStatic()
			->setBody("\$x = 'x';\nif (true) {\n\treturn [" . implode(', ', Strings) . "];\n}")
			->addAttribute('Foo', [[new Literal(Strings[0])]]);

		eval(substr($printer->printFile($file), 5));
		$name = "Test$i\\Demo";
		Assert::same($expected, $name::get());
		Assert::same([[$expected[0]], $expected[2]], $name::Value);
		Assert::same([[$expected[0]]], (new ReflectionMethod($name, 'get'))->getAttributes()[0]->getArguments());
	}
});


test('blank lines in constants', function () {
	$class = new ClassType('Constants');
	$class->addConstant('First', new Literal("<<<'X'\nfoo\n\nbar;\nX"));
	$class->addConstant('Second', 2);

	eval((string) $class);
	Assert::same("foo\n\nbar;", Constants::First);
});


test('loaded code', function () use ($printers, $expected) {
	$strings = implode(', ', Strings);
	foreach ($printers as $i => $printer) {
		$file = PhpFile::fromCode("<?php
			class Loaded$i
			{
				public static function get()
				{
					\$x = 'x';
					?>\n<p>\n\ta \n\t</p>\n\t<?php
					return [$strings];
				}
			}
		");
		eval(substr($printer->printFile($file), 5));
		ob_start();
		Assert::same($expected, "Loaded$i"::get());
		Assert::same("<p>\n\ta \n\t</p>\n\t", ob_get_clean());
	}
});


test('multi-line key in interpolation', function () use ($printers) {
	foreach ($printers as $i => $printer) {
		$file = PhpFile::fromCode("<?php function getItem$i(\$a) { return \"{\$a[\"a\nb\"]}\"; }");
		eval(substr($printer->printFile($file), 5));
		Assert::same('first', "getItem$i"(["a\nb" => 'first', "a\n\tb" => 'second']));
	}
});


test('code around strings is indented and trimmed', function () {
	$class = new ClassType('Demo');
	$class->addMethod('get')
		->setBody("\$a = 'x\n\ty'; \n\tfoo(); \t\n");

	Assert::same(
		"class Demo\n{\n    public function get()\n    {\n        \$a = 'x\n\ty';\n            foo();\n    }\n}\n",
		(new PsrPrinter)->printClass($class),
	);
});
