<?php

declare(strict_types=1);

/*
 * This file is part of Alengo\Bundle\AlengoFormBundle.
 *
 * (c) alengo
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\ORMSetup;

/*
 * The entity manager phpstan-doctrine reads the mapping from (to type query results). It never connects.
 */
require __DIR__ . '/../../vendor/autoload.php';

$config = ORMSetup::createAttributeMetadataConfig([__DIR__ . '/../../src/Entity'], true);
// Symfony 8 dropped the LazyGhost of symfony/var-exporter: Doctrine then needs PHP 8.4 native lazy objects for proxies.
if (\PHP_VERSION_ID >= 80400) {
    $config->enableNativeLazyObjects(true);
}

return new EntityManager(DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true], $config), $config);
