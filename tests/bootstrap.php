<?php

/*
 * Unit tests run without REDAXO: the Composer autoloader of the addon is enough.
 *
 *     composer install && vendor/bin/phpunit
 *
 * Classes of the REDAXO core that are only used as types are replaced by empty stubs.
 */

require dirname(__DIR__) . '/vendor/autoload.php';

if (!class_exists('rex_user', false)) {
    // only needed as parameter type of Query
    eval('class rex_user {}');
}
