<?php

/*
 * Only for shared hosting, where the domain opens this folder instead of public/.
 * The .htaccess next to this file refuses every other project file.
 */
$_SERVER['SCRIPT_FILENAME'] = __FILE__;

require __DIR__.'/public/index.php';
