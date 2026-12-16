<?php declare(strict_types=1);

/**
 * Test: Nette\PhpGenerator\Printer and whitespace & Unicode in bodies
 */

use Nette\PhpGenerator\{Dumper, GlobalFunction, Literal};
use Tester\Assert;

require __DIR__ . '/../bootstrap.php';

class_exists(Normalizer::class); // Strings::normalize() uses it only when loaded


test('line endings and surrounding whitespace are unified', function () {
	$function = new GlobalFunction('test');
	$function->setBody("\r\n\r\n\$a = 1; \t\r\n\r\n\$b = 2;\r\$c = 3;  \n\n");
	same(
		<<<'XX'
			function test()
			{
				$a = 1;

				$b = 2;
				$c = 3;
			}

			XX,
		(string) $function,
	);
});


test('inserted names are kept', function () {
	$name = "a\u{37E}\u{1FEF}b\u{1FEF}\u{2028}c"; // NFC turns them into ; and `
	$function = new GlobalFunction('test');
	$function->setBody('A::?();', [$name]);
	Assert::contains("A::$name();", (string) $function);
});


test('dumped strings are kept', function () {
	$value = ["a\u{2028}b\u{2029}", "e\u{301}", "\u{37E}", "a \t\r\n b\r"];
	$function = new GlobalFunction('testStrings');
	$function->setBody('return [?, ?];', [$value, new Literal('[...?]', [$value])]);
	eval($function);
	Assert::same([$value, $value], testStrings());

	Assert::same($value, eval('return ' . (new Dumper)->dump(new Literal('?', [$value])) . ';'));
});


test('long whitespace', function () {
	$function = new GlobalFunction('test');
	$function->setBody('$a' . str_repeat(' ', 10_000) . '= 1;' . str_repeat(" \n", 10_000));
	Assert::contains('= 1;', (string) $function);
});
