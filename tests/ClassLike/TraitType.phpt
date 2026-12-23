<?php declare(strict_types=1);

use Nette\PhpGenerator\TraitType;

require __DIR__ . '/../bootstrap.php';


test('abstract method can be private', function () {
	$trait = new TraitType('Foo');
	$trait->addMethod('bar')->setAbstract()->setPrivate();

	same(<<<'XX'
		trait Foo
		{
			abstract private function bar();
		}

		XX, (string) $trait);
});
