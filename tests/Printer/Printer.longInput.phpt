<?php declare(strict_types=1);

/**
 * Test: Nette\PhpGenerator\Printer and time linear to the length of input, even without JIT.
 * @phpIni pcre.jit=0
 */

use Nette\PhpGenerator\ClassType;
use Tester\Assert;

require __DIR__ . '/../bootstrap.php';


$start = hrtime(true);
foreach ([' ', "\t", '*/', '/**/', "'a',", "'", '"', '\\', '?>', '{', '$'] as $fragment) {
	$body = '// x' . str_repeat($fragment, 50_000) . 'x';
	$class = new ClassType('Demo');
	$class->addMethod('foo')->setBody($body);
	Assert::contains(substr($body, 0, 1000), (string) $class);
}

Assert::true((hrtime(true) - $start) / 1e9 < 5);
