<?php

declare(strict_types=1);

use Nette\PhpGenerator\Extractor;
use Nette\PhpGenerator\PhpFile;
use Tester\Assert;


require __DIR__ . '/../bootstrap.php';


$extractor = new Extractor('<?php
function quoted()
{
	return \'
a \\\\ \\\' " $b {$c}
\';
}

function doubleQuoted()
{
	return "
a \\\\ \' \\" \\$b \\x07 $c
	{$d["x"]}
";
}

function heredoc()
{
	return <<<DOC
a \\\\ \' " \\" \\$b $c
DOC;
}

function nowdoc()
{
	return <<<\'DOC\'
a \\\\ \' " $b {$c}
d
DOC;
}
');

Assert::same('return "\na \\\\ \' \" \$b {\$c}\n";', $extractor->extractFunctionBody('quoted'));
Assert::same('return "\na \\\\ \' \" \$b \x07 $c\n\t{$d["x"]}\n";', $extractor->extractFunctionBody('doubleQuoted'));
Assert::same('return "a \\\\ \' \" \\\\\" \$b $c";', $extractor->extractFunctionBody('heredoc'));
Assert::same('return "a \\\\\\\\ \' \" \$b {\$c}\nd";', $extractor->extractFunctionBody('nowdoc'));


// value of a string is kept
foreach ([
	"\n", "\n\\", "\\\n", "\n\"; evil(); //", "\n\\\"; evil(); //", "\n\$a {\$a} \${evil()} {\${evil()}}",
	"\n'; evil(); //", "\n\x00\x07\x08\e\x7F", "\n\u{2028}\u{37E}", "\n\\n \\x41 \\u{41} \\101",
] as $i => $value) {
	$quoted = var_export($value, true);
	$escaped = addcslashes($value, '\\$');
	$code = "<?php
class Strings$i
{
	const Quoted = $quoted;

	public static function get()
	{
		\$b = 'B';
		return [
			$quoted,
			\"" . addcslashes($escaped, '"') . "\$b\",
			<<<X
$escaped\$b
X
			,
			<<<'X'
$value
X
			,
		];
	}
}
";
	eval('?>' . $code);
	$class = "Strings$i";
	Assert::same([$value, $value . 'B', $value . 'B', $value], $class::get());

	eval('?>' . str_replace($class, "Loaded$i", (string) PhpFile::fromCode($code)));
	$class = "Loaded$i";
	Assert::same($value, constant("$class::Quoted"));
	Assert::same([$value, $value . 'B', $value . 'B', $value], $class::get());
}
