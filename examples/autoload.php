<?php
declare(strict_types = 1);

// loads each example class from the folder matching its namespace, e.g. hexydec\ugraph\examples\line\basic from line/basic.php
\spl_autoload_register(function (string $class) : void {
	$prefix = 'hexydec\\ugraph\\examples\\';
	if (\str_starts_with($class, $prefix)) {
		$file = __DIR__.'/'.\str_replace('\\', '/', \substr($class, \strlen($prefix))).'.php';
		if (\preg_match('/^[a-z\\\\]+$/', \substr($class, \strlen($prefix))) && \is_file($file)) {
			require $file;
		}
	}
});
