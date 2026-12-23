<?php declare(strict_types=1);

/**
 * Test: Nette\PhpGenerator\Printer and tags of names
 */

use Nette\PhpGenerator\{Dumper, Helpers, Literal, PhpFile, PhpNamespace};
use Tester\Assert;

require __DIR__ . '/../bootstrap.php';


test('tagged names are simplified', function () {
	$namespace = new PhpNamespace('Abc');
	$namespace->addUse('Foo\Bar');
	$namespace->addUseFunction('Foo\func');
	$namespace->addUseConstant('Foo\CONSTANT');

	$code = 'new /*(n*/\Foo\Bar(/*(f*/\Foo\func(/*(c*/\Foo\CONSTANT), /*(n*/Abc\Test::A, "{$a[/*(n*/\Foo\Bar::B]}")';
	Assert::same('new Bar(func(CONSTANT), Test::A, "{$a[Bar::B]}")', Helpers::simplifyTaggedNames($code, $namespace));
	Assert::same('new \Foo\Bar(\Foo\func(\Foo\CONSTANT), Abc\Test::A, "{$a[\Foo\Bar::B]}")', Helpers::simplifyTaggedNames($code, null));
});


test('names in property hooks are simplified', function () {
	$file = new PhpFile;
	$class = $file->addNamespace('Abc')->addClass('Demo');
	$class->addProperty('short')->addHook('get', '/*(n*/\Abc\Foo::A');
	$class->addProperty('full')->addHook('get')->setBody('return /*(n*/\Abc\Foo::A;');

	Assert::contains('get => Foo::A;', (string) $file);
	Assert::contains('return Foo::A;', (string) $file);
});


test('tag is only a comment followed by a name', function () {
	$namespace = new PhpNamespace('Abc');
	foreach ([
		"'/*(n*/\\Abc\\Foo'",
		'"/*(n*/\Abc\Foo"',
		'"/*(n*/\Abc\Foo $a"',
		"<<<'X'\n/*(n*/\\Abc\\Foo\nX",
		"<<<X\n/*(n*/\\Abc\\Foo \$a\nX",
		'// /*(n*/\Abc\Foo',
		'/*(n*/ \Abc\Foo',
		'/*(x*/\Abc\Foo',
		'/*(n*/$a',
		'/*(n*/',
		'/*(n',
	] as $code) {
		Assert::same($code, Helpers::simplifyTaggedNames($code, $namespace));
	}
});


test('strings survive printing', function () {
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
});


test('strings escaped by user survive printing', function () {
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
});


test('attribute arguments survive printing', function () {
	foreach (["/*(n*/')] function evil() {} //", '/*(n*/*(n*/\")] function evil() {} //'] as $i => $value) {
		$file = new PhpFile;
		$file->addClass("TestAttribute$i")->addAttribute('Foo', [$value, 'name' => $value]);

		eval('?>' . $file);
		Assert::same([$value, 'name' => $value], (new ReflectionClass("TestAttribute$i"))->getAttributes()[0]->getArguments());
	}
});


test('strings in loaded code survive printing', function () {
	$file = PhpFile::fromCode(<<<'XX'
		<?php
		namespace Abc;

		class Loaded
		{
			const A = 'a' . '/*(n*/\\';
			const B = '; } evil(); class Foo { const X = 1; //';

			public static function get()
			{
				$a = '/*(n*/\\';
				$b = '; evil(); //';
				return [$a, $b, "/*(n*/\\", <<<'X'
					/*(n*/\Abc\Foo
					X];
			}
		}
		XX);

	eval('?>' . $file);
	Assert::same('a/*(n*/\\', Abc\Loaded::A);
	Assert::same('; } evil(); class Foo { const X = 1; //', Abc\Loaded::B);
	Assert::same(['/*(n*/\\', '; evil(); //', '/*(n*/\\', '/*(n*/\Abc\Foo'], Abc\Loaded::get());
});


test('long input', function () {
	foreach (['/*(n*/', '/*(n*', '/*('] as $fragment) {
		$value = str_repeat($fragment, 10_000);
		Assert::same($value, eval('return ' . (new Dumper)->dump($value) . ';'));

		$code = var_export($value, true);
		Assert::same($code, Helpers::simplifyTaggedNames($code, null));
	}
});
