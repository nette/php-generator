<?php

declare(strict_types=1);

use Nette\PhpGenerator\Extractor;
use Nette\PhpGenerator\PhpFile;
use Tester\Assert;


require __DIR__ . '/../bootstrap.php';


$extractor = new Extractor('<?php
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
');

Assert::match(
	"\$a = 10;\necho 123;",
	$extractor->extractFunctionBody('NS\bar1')
);


// body may start and end with HTML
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
		$capture(function () use ($body) { eval("$body\n"); }),
		$capture(function () use ($class) { $class::foo(); })
	);
}


$extractor = new Extractor('<?php function foo() { }');
Assert::same('', $extractor->extractFunctionBody('foo'));
