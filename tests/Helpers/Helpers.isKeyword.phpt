<?php declare(strict_types=1);

use Nette\PhpGenerator\{Helpers, PhpNamespace};
use Tester\Assert;

require __DIR__ . '/../bootstrap.php';


Assert::true(Helpers::isKeyword('match'));
Assert::true(Helpers::isKeyword('Match'));
Assert::true(Helpers::isKeyword('__CLASS__'));
Assert::true(Helpers::isKeyword('self'));
Assert::true(Helpers::isKeyword('static'));
Assert::true(Helpers::isKeyword('int'));
Assert::false(Helpers::isKeyword('Item'));
Assert::false(Helpers::isKeyword('Item\match'));
Assert::false(Helpers::isKeyword('\Item\match'));
Assert::false(Helpers::isKeyword('enum'));
Assert::false(Helpers::isKeyword(''));

// class_alias() can create a class \match, but not \int
Assert::false(Helpers::isKeyword('\match'));
Assert::true(Helpers::isKeyword('\int'));
Assert::true(Helpers::isKeyword('\Self'));
Assert::true(Helpers::isKeyword('\static'));

// functions and constants can be named int
foreach ([PhpNamespace::NameFunction, PhpNamespace::NameConstant] as $of) {
	Assert::true(Helpers::isKeyword('match', $of));
	Assert::true(Helpers::isKeyword('static', $of));
	Assert::false(Helpers::isKeyword('\match', $of));
	Assert::false(Helpers::isKeyword('int', $of));
	Assert::false(Helpers::isKeyword('\int', $of));
}
