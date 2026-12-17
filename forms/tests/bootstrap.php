<?php

use Tomorrow\WordPress\Autoloader;

define( 'ABSPATH', __DIR__ . '/' );

require dirname( __DIR__, 2 ) . '/vendor/autoload.php';
require dirname( __DIR__, 2 ) . '/lib/vendor/autoload.php';

Autoloader::register( 'Tomorrow\\Forms\\', dirname( __DIR__ ) . '/src' );
Autoloader::register( 'Tomorrow\\Tests\\', __DIR__ );
