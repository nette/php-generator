<?php declare(strict_types=1);

use Nette\PhpGenerator\InterfaceType;
use Tester\Assert;

require __DIR__ . '/../bootstrap.php';


Assert::exception(function () {
	$interface = new InterfaceType('Demo');
	$interface->addProperty('first', 123);
	$interface->validate();
}, Nette\InvalidStateException::class, 'Property Demo::$first: Interface cannot have initialized properties.');

Assert::exception(function () {
	$interface = new InterfaceType('Demo');
	$interface->addProperty('first');
	$interface->validate();
}, Nette\InvalidStateException::class, 'Property Demo::$first: Interface cannot have properties without hooks.');

Assert::exception(function () {
	$interface = new InterfaceType('Demo');
	$interface->addProperty('first')->setProtected()->addHook('get');
	$interface->validate();
}, Nette\InvalidStateException::class, 'Property Demo::$first: Interface cannot have non-public properties.');

Assert::exception(function () {
	$interface = new InterfaceType('Demo');
	$interface->addProperty('first')->setFinal()->addHook('get');
	$interface->validate();
}, Nette\InvalidStateException::class, 'Property Demo::$first: Interface cannot have final properties.');

Assert::exception(function () {
	$interface = new InterfaceType('Demo');
	$interface->addConstant('First', 123)->setPrivate();
	$interface->validate();
}, Nette\InvalidStateException::class, 'Constant Demo::First: Interface cannot have non-public constants.');

Assert::exception(function () {
	$interface = new InterfaceType('Demo');
	$interface->addMethod('foo')->setProtected();
	$interface->validate();
}, Nette\InvalidStateException::class, 'Method Demo::foo(): Interface cannot have non-public methods.');

Assert::exception(function () {
	$interface = new InterfaceType('Demo');
	$interface->addMethod('foo')->setFinal();
	$interface->validate();
}, Nette\InvalidStateException::class, 'Method Demo::foo(): Interface cannot have final methods.');

Assert::noError(function () {
	$interface = new InterfaceType('Demo');
	$interface->addConstant('First', 123)->setFinal()->setPublic();
	$interface->addMethod('foo')->setAbstract()->setPublic();
	$interface->addMethod('bar')->setStatic();
	$interface->validate();
});
