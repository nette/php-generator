<?php

/**
 * Test: Nette\PhpGenerator\Printer and tags of names
 */

declare(strict_types=1);

use Nette\PhpGenerator\Dumper;
use Nette\PhpGenerator\Helpers;
use Nette\PhpGenerator\Literal;
use Nette\PhpGenerator\PhpFile;
use Nette\PhpGenerator\PhpNamespace;
use Tester\Assert;


require __DIR__ . '/../bootstrap.php';


(function () { // tagged names are simplified
	$namespace = new PhpNamespace('Abc');
	$namespace->addUse('Foo\Bar');
	$namespace->addUse('Foo\func', null, $namespace::NameFunction);
	$namespace->addUse('Foo\CONSTANT', null, $namespace::NameConstant);

	$code = 'new /*(n*/\Foo\Bar(/*(f*/\Foo\func(/*(c*/\Foo\CONSTANT), /*(n*/Abc\Test::A, "{$a[/*(n*/\Foo\Bar::B]}")';
	Assert::same('new Bar(func(CONSTANT), Test::A, "{$a[Bar::B]}")', Helpers::simplifyTaggedNames($code, $namespace));
	Assert::same('new \Foo\Bar(\Foo\func(\Foo\CONSTANT), Abc\Test::A, "{$a[\Foo\Bar::B]}")', Helpers::simplifyTaggedNames($code, null));
	Assert::same('/*(n*/ Bar', Helpers::simplifyTaggedNames('/*(n*/ /*(n*/\Foo\Bar', $namespace));
	Assert::same('List\Match', Helpers::simplifyTaggedNames('/*(n*/\Abc\List\Match', $namespace));
})();


(function () { // tag is only a comment followed by a name
	$namespace = new PhpNamespace('Abc');
	foreach ([
		"'/*(n*/\\Abc\\Foo'",
		'"/*(n*/\Abc\Foo"',
		'"/*(n*/\Abc\Foo $a"',
		"<<<'X'\n/*(n*/\\Abc\\Foo\nX\n",
		"<<<X\n/*(n*/\\Abc\\Foo \$a\nX\n",
		'// /*(n*/\Abc\Foo',
		'/*(n*/ \Abc\Foo',
		'/*(x*/\Abc\Foo',
		'/*(n*/$a',
		'/*(n*/123',
		'/*(n*/',
	] as $code) {
		Assert::same($code, Helpers::simplifyTaggedNames($code, $namespace));
	}
})();


(function () { // strings survive printing
	foreach (['', 'Abc'] as $i => $namespace) {
		foreach (['n', 'f', 'c'] as $of) {
			$value = [
				"/*($of*/'; evil(); //",
				"/*($of*/\\",
				'; evil(); //',
				"/*($of*/Abc\\Foo",
				"/*($of*/\$x\n",
				"/*($of*/' => 1]; evil(); //" => 'key',
				"/*($of*/*($of*/\\\"; evil(); //",
				"/*($of*/*($of*/Abc\\\"; evil(); //",
			];
			$file = new PhpFile;
			$class = $file->addNamespace($namespace)->addClass("Test$i$of");
			$class->addConstant('Value', $value);
			$class->addMethod('get')
				->setStatic()
				->setBody('return ?;', [$value]);

			eval('?>' . $file);
			$name = ltrim("$namespace\\Test$i$of", '\\');
			Assert::same($value, constant("$name::Value"));
			Assert::same($value, $name::get());
		}
	}
})();


(function () { // strings escaped by user survive printing
	foreach (['', 'Abc'] as $i => $namespace) {
		foreach (["/*(n*/'; evil(); //", "/*(n*/Abc\\'; evil(); //", '/*(n*/Foo\\'] as $j => $value) {
			$file = new PhpFile;
			$class = $file->addNamespace($namespace)->addClass("Exported$i$j");
			$class->addConstant('Value', new Literal(var_export($value, true)));
			$class->addMethod('get')
				->setStatic()
				->setBody('return ' . var_export($value, true) . ';');

			eval('?>' . $file);
			$name = ltrim("$namespace\\Exported$i$j", '\\');
			Assert::same($value, constant("$name::Value"));
			Assert::same($value, $name::get());
		}
	}
})();


(function () { // attribute arguments survive printing
	foreach (["/*(n*/')] function evil() {} //", '/*(n*/*(n*/\")] function evil() {} //'] as $i => $value) {
		$file = new PhpFile;
		$file->addClass("TestAttribute$i")->addAttribute('Foo', [$value, 'name' => $value]);

		eval('?>' . $file);
		Assert::false(function_exists('evil'));
		if (PHP_VERSION_ID >= 80000) {
			Assert::same([$value, 'name' => $value], (new ReflectionClass("TestAttribute$i"))->getAttributes()[0]->getArguments());
		}
	}
})();


(function () { // strings in loaded code survive printing
	$file = PhpFile::fromCode('<?php
namespace Abc;

class Loaded
{
	const A = "a" . \'/*(n*/\\\\\';
	const B = "; } evil(); class Foo { const X = 1; //";

	public static function get()
	{
		$a = \'/*(n*/\\\\\';
		$b = "; evil(); //";
		return [$a, $b, "/*(n*/\\\\"];
	}
}
');

	eval('?>' . $file);
	Assert::same('a/*(n*/\\', Abc\Loaded::A);
	Assert::same('; } evil(); class Foo { const X = 1; //', Abc\Loaded::B);
	Assert::same(['/*(n*/\\', '; evil(); //', '/*(n*/\\'], Abc\Loaded::get());
})();


(function () { // long input
	foreach (['/*(n*/', '/*(n*', '/*('] as $fragment) {
		$value = str_repeat($fragment, 10000);
		Assert::same($value, eval('return ' . (new Dumper)->dump($value) . ';'));

		$code = var_export($value, true);
		Assert::same($code, Helpers::simplifyTaggedNames($code, null));
	}

	$code = '/*(n*/' . str_repeat('a\\', 50000) . 'b';
	Assert::same(substr($code, 6), Helpers::simplifyTaggedNames($code, null));
})();
