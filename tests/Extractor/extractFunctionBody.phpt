<?php declare(strict_types=1);

use Nette\PhpGenerator\Extractor;
use Tester\Assert;

require __DIR__ . '/../bootstrap.php';


$extractor = new Extractor(<<<'XX'
	<?php
	namespace NS;

	function bar1()
	{
		$a = 10;
		echo 123;
	}

	function bar2()
	{
		echo "hello";
	}

	XX);

Assert::match(
	"\$a = 10;\necho 123;",
	$extractor->extractFunctionBody('NS\bar1'),
);


test('only CR and LF break lines', function () {
	$extractor = new Extractor("<?php\r\nfunction foo()\r{\r\n\t// note\u{2028}evil();\r\n\treturn '\u{2028}\u{2029}';\r\n}");
	Assert::same("// note\u{2028}evil();\nreturn '\u{2028}\u{2029}';", $extractor->extractFunctionBody('foo'));
});
