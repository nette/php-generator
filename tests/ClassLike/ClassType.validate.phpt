<?php declare(strict_types=1);

use Nette\PhpGenerator\ClassType;
use Tester\Assert;

require __DIR__ . '/../bootstrap.php';


Assert::exception(function () {
	$class = new ClassType('A');
	$class->setFinal()->setAbstract();
	$class->validate();
}, Nette\InvalidStateException::class, "Class 'A' cannot be abstract and final at the same time.");

Assert::exception(function () {
	$class = new ClassType('A');
	$class->setAbstract()->setFinal();
	$class->validate();
}, Nette\InvalidStateException::class, "Class 'A' cannot be abstract and final at the same time.");

Assert::exception(function () {
	$class = new ClassType;
	$class->setAbstract();
	$class->validate();
}, Nette\InvalidStateException::class, 'Anonymous class cannot be abstract or final.');

Assert::exception(function () {
	$class = new ClassType('A');
	$class->setAbstract();
	$class->addMethod('foo')->setAbstract()->setPrivate();
	$class->validate();
}, Nette\InvalidStateException::class, 'Method foo() cannot be abstract and private at the same time.');

Assert::exception(function () {
	$class = new ClassType('A');
	$class->setReadOnly();
	$class->addProperty('first')->setType('int')->addHook('get', '1');
	$class->addMethod('__construct')->addParameter('first');
	$class->validate();
}, Nette\InvalidStateException::class, 'Property $first: Read-only class cannot have properties with hooks.');

Assert::exception(function () {
	$class = new ClassType('A');
	$class->setReadOnly();
	$class->addMethod('__construct')->addPromotedParameter('first')->setType('int')->addHook('get', '1');
	$class->validate();
}, Nette\InvalidStateException::class, 'Property $first: Read-only class cannot have properties with hooks.');

Assert::noError(function () {
	$class = new ClassType('A');
	$class->setReadOnly();
	$class->addProperty('first')->setType('int');
	$class->addMethod('__construct')->addPromotedParameter('second')->setType('int');
	$class->validate();
});
