<?php

/**
 * Test: Nette\PhpGenerator\Printer and whitespace, control characters & Unicode
 */

declare(strict_types=1);

use Nette\PhpGenerator\ClassType;
use Nette\PhpGenerator\PhpFile;
use Tester\Assert;


require __DIR__ . '/../bootstrap.php';

class_exists(Normalizer::class); // Strings::normalize() uses it only when loaded


// line endings and surrounding whitespace are unified
$class = new ClassType('Test');
$class->addMethod('foo')
	->setBody("\$a = 1; \t\r\n\r\n\$b = 2;\r\$c = 3;  \n\n");
same(
	'class Test
{
	public function foo()
	{
		$a = 1;

		$b = 2;
		$c = 3;
	}
}
',
	(string) $class
);


// names are kept
$name = "a\u{37E}\u{1FEF}b\u{1FEF}\u{2028}c"; // NFC turns them into ; and `
$class = new ClassType('Test');
$class->addMethod($name)
	->setBody('A::?();', [$name]);
Assert::contains("function $name()", (string) $class);
Assert::contains("A::$name();", (string) $class);


// strings are kept
$value = ["a\u{2028}b\u{2029}", "e\u{301}", "\u{37E}", "a \t\r\n b\r", "\x00\x7F"];
$file = new PhpFile;
$class = $file->addClass('TestStrings');
$class->addConstant('Value', $value);
$class->addMethod('get')
	->setStatic()
	->setBody('return ?;', [$value]);
eval('?>' . $file);
Assert::same($value, TestStrings::Value);
Assert::same($value, TestStrings::get());


// comment cannot be closed
$file = new PhpFile;
$file->addComment("*\x01/ evil(); /*");
$class = $file->addClass('TestComments');
$class->addComment("*\x01/ evil(); /*");
$class->addMethod('foo')
	->addComment("*\x7F/ evil(); /*\n*\r/ evil(); /*");
eval('?>' . $file);
Assert::true(class_exists(TestComments::class, false));


// long whitespace
$class = new ClassType('Test');
$class->addMethod('foo')
	->setBody('$a' . str_repeat(' ', 10000) . '= 1;' . str_repeat(" \n", 10000));
Assert::contains('= 1;', (string) $class);
