<?php declare(strict_types=1);

/**
 * Test: Nette\PhpGenerator\Printer and tags of names inside dumped strings
 */

use Nette\PhpGenerator\{Dumper, PhpFile};
use Tester\Assert;

require __DIR__ . '/../bootstrap.php';


test('tag is never dumped', function () {
	$dumper = new Dumper;
	Assert::same('"/\x2A(n*/Foo"', $dumper->dump('/*(n*/Foo'));
	Assert::same('"/\x2A(f*/\xFF"', $dumper->dump("/*(f*/\xFF"));
	Assert::same("'/*(x*/ /*n*/'", $dumper->dump('/*(x*/ /*n*/'));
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


test('attribute arguments survive printing', function () {
	$value = "/*(n*/')] function evil() {} //";
	$file = new PhpFile;
	$file->addClass('TestAttribute')->addAttribute('Foo', [$value, 'name' => $value]);

	eval('?>' . $file);
	Assert::same([$value, 'name' => $value], (new ReflectionClass('TestAttribute'))->getAttributes()[0]->getArguments());
});


test('long input', function () {
	foreach (['/*(n*/', '/*(n*', '/*('] as $fragment) {
		$value = str_repeat($fragment, 10_000);
		Assert::same($value, eval('return ' . (new Dumper)->dump($value) . ';'));
	}
});
