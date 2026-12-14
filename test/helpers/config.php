<?php

/**
 * In order to run these unit tests, you need to install the required packages using Composer:
 *
 *    $ composer install
 *
 * After that you can run the tests by invoking the local PHPUnit
 *
 * To run all test simply use:
 *
 *    $ vendor/bin/phpunit
 *
 * Or run a single test file by specifying its path:
 *
 *    $ vendor/bin/phpunit test/InflectorTest.php
 **/
require_once __DIR__ . '/../../vendor/autoload.php';

require_once __DIR__ . '/../../vendor/phpunit/phpunit/src/Framework/TestCase.php';
require_once 'DatabaseTestCase.php';
require_once 'AdapterTestCase.php';

require_once __DIR__ . '/../../ActiveRecord.php';

// whether to run the slow non-crucial tests
$GLOBALS['slow_tests'] = '1' === getenv('SLOW_TESTS');

// whether to show warnings when Log or Memcache is missing
$GLOBALS['show_warnings'] = true;

if ('false' !== getenv('LOG')) {
    DatabaseTestCase::$log = true;
}

ActiveRecord\Config::initialize(function ($cfg) {
    $connections = [
        'mysql'  => getenv('PHPAR_MYSQL') ?: 'mysql://test:test@127.0.0.1:3306/test',
        'pgsql'  => getenv('PHPAR_PGSQL') ?: 'pgsql://test:test@127.0.0.1:5432/test',
        'sqlite' => getenv('PHPAR_SQLITE') ?: 'sqlite://test.db'
    ];
    $database = getenv('DATABASE');
    if (false === $database || '' === $database) {
        $database = null;
    }
    if (null !== $database && !isset($connections[$database])) {
        throw new InvalidArgumentException('DATABASE must be mysql, pgsql, or sqlite.');
    }

    // Class-level fixture loading must use the same default as individual tests.
    $cfg->set_connections($connections, $database ?? 'mysql');

    if ((null === $database || 'sqlite' === $database)
        && in_array('sqlite', PDO::getAvailableDrivers(), true)
        && 'skip' !== $connections['sqlite']) {
        // SqliteAdapter opens an existing file, including during class-level setup.
        $path = ActiveRecord\Connection::parse_connection_url($connections['sqlite'])['host'];
        if (!file_exists($path)) {
            $file = fopen($path, 'x');
            if (false === $file) {
                throw new RuntimeException('Could not create the SQLite test database: ' . $path);
            }
            fclose($file);
            register_shutdown_function(static function () use ($path): void {
                unlink($path);
            });
        }
    }

    if (class_exists('Monolog\Logger')) { // Monolog installed
        $log = new Monolog\Logger('arlog');
        $log->pushHandler(new Monolog\Handler\StreamHandler(
            dirname(__FILE__) . '/../log/query.log',
            Monolog\Level::Warning)
        );

        $cfg->set_logging(true);
        $cfg->set_logger($log);
    } else {
        if ($GLOBALS['show_warnings'] && !isset($GLOBALS['show_warnings_done'])) {
            echo "(Logging SQL queries disabled, PEAR::Log not found.)\n";
        }

        DatabaseTestCase::$log = false;
    }

    if ($GLOBALS['show_warnings']  && !isset($GLOBALS['show_warnings_done'])) {
        if (!extension_loaded('memcache')) {
            echo "(Cache Tests will be skipped, Memcache not found.)\n";
        }
    }

    date_default_timezone_set('UTC');

    $GLOBALS['show_warnings_done'] = true;
});

error_reporting(E_ALL | E_STRICT);
