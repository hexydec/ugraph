<?php
require(dirname(__DIR__).'/src/autoload.php');
require(__DIR__.'/builder/autoload.php');

$obj = new \hexydec\ugraph\builder();
$html = $obj->draw();

echo $html;
