<?php declare(strict_types=1);

use Nette\PhpGenerator\{Extractor, PhpFile};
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


test('body may start and end with HTML', function () {
	$capture = function (Closure $function): string {
		ob_start();
		$function();
		return ob_get_clean();
	};

	foreach ([
		'?>evil();<?php',
		'?>a<?php echo 1; ?>b<?php',
		'echo 1 ?><?php',
		'?><?= 1 ?><?php',
		'if (1): ?>a<?php endif ?>b<?php',
		'/* { */ ?>a<?php // }',
	] as $body) {
		$extractor = new Extractor("<?php function foo() { $body\n }");
		Assert::same($body, $extractor->extractFunctionBody('foo'));

		$class = 'Html' . md5($body);
		eval('?>' . PhpFile::fromCode("<?php class $class { static function foo() { $body\n } }"));
		Assert::same(
			$capture(fn() => eval("$body\n")),
			$capture(fn() => $class::foo()),
		);
	}
});


test('only CR and LF break lines', function () {
	$extractor = new Extractor("<?php\r\nfunction foo()\r{\r\n\t// note\u{2028}evil();\r\n\treturn '\u{2028}\u{2029}';\r\n}");
	Assert::same("// note\u{2028}evil();\nreturn '\u{2028}\u{2029}';", $extractor->extractFunctionBody('foo'));
});
