<?php declare(strict_types=1);

use Nette\PhpGenerator\ClassType;
use Tester\Assert;

require __DIR__ . '/../bootstrap.php';
require __DIR__ . '/../fixtures/bodies.php';


Assert::exception(
	fn() => ClassType::from(PDO::class, withBodies: true),
	Nette\NotSupportedException::class,
	'The $withBodies parameter cannot be used for anonymous or internal classes or interfaces.',
);


Assert::exception(
	fn() => ClassType::from(new class {
		public function f()
		{
		}
	}, withBodies: true),
	Nette\NotSupportedException::class,
	'The $withBodies parameter cannot be used for anonymous or internal classes or interfaces.',
);


$res = ClassType::from(Abc\Class7::class, withBodies: true);
Assert::matchFile(__DIR__ . '/expected/ClassType.from.bodies.expect', (string) $res);


class NestedAnonymousClass
{
	public function make()
	{
		return new class {
			public function make()
			{
				return 2;
			}
		};
	}
}

$res = ClassType::from(NestedAnonymousClass::class, withBodies: true);
same(
	<<<'XX'
		return new class {
			public function make()
			{
				return 2;
			}
		};
		XX,
	$res->getMethod('make')->getBody(),
);


if (class_exists(PhpParser\Node\PropertyHook::class)) {
	require __DIR__ . '/../fixtures/classes.84.php';
	$res = [];
	$res[] = ClassType::from(Abc\PropertyHookSignatures::class, withBodies: true);
	$res[] = ClassType::from(Abc\AbstractHookSignatures::class, withBodies: true);
	$res[] = ClassType::from(Abc\PropertyHookSignaturesChild::class, withBodies: true);
	sameFile(__DIR__ . '/expected/ClassType.from.bodies.84.expect', implode("\n", $res));
}
