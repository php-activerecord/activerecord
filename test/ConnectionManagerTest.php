<?php

use ActiveRecord\Config;
use ActiveRecord\ConnectionManager;

class ConnectionManagerTest extends DatabaseTestCase
{
    public function testGetConnectionWithNullConnection()
    {
        $this->assertNotNull(ConnectionManager::get_connection(null));
        $this->assertNotNull(ConnectionManager::get_connection());
    }

    public function testGetConnection()
    {
        $name = Config::instance()->get_default_connection();
        $this->assertSame($name, ConnectionManager::get_connection($name)->protocol);
    }

    public function testGetConnectionUsesExistingObject()
    {
        $name = Config::instance()->get_default_connection();
        $a = ConnectionManager::get_connection($name);
        $this->assertSame($a, ConnectionManager::get_connection($name));
    }

    public function testGetConnectionCreatesNewObjectAfterDroppingCachedConnection()
    {
        $name = Config::instance()->get_default_connection();
        $connection = ConnectionManager::get_connection($name);
        ConnectionManager::drop_connection($name);
        $this->assertNotSame($connection, ConnectionManager::get_connection($name));
    }
}
