<?php declare(strict_types=1);

use Nette\PhpGenerator\{PhpFile, PhpNamespace};

require __DIR__ . '/../bootstrap.php';

$namespace = new PhpNamespace('Foo');
$namespace->addClass('Bar');

$phpFile = new PhpFile;
$phpFile->addNamespace('Foo');
@$phpFile->addNamespace($namespace); // @ deprecated call tested on purpose; overwrites the empty namespace


same(
	<<<'XX'
		<?php

		namespace Foo;

		class Bar
		{
		}

		XX,
	(string) $phpFile,
);
