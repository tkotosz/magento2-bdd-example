<?php

declare(strict_types=1);

use Acme\Test\StockIndicatorExport\ApplicationContext;
use Acme\Test\StockIndicatorExport\DomainContext;
use Acme\Test\StockIndicatorExport\EndToEndContext;
use Acme\Test\StockIndicatorExport\IntegrationContext;
use Acme\Test\StockIndicatorExport\TransformationsContext;
use Behat\Config\Config;
use Behat\Config\Extension;
use Behat\Config\Profile;
use Behat\Config\Suite;
use Bex\Behat\Magento2Extension\ServiceContainer\Magento2Extension;

/**
 * The stock indicator export feature, tested at four levels: one suite each (see README.md)
 */
return (new Config())->withProfile(
    (new Profile('default'))
        ->withExtension(new Extension(Magento2Extension::class))
        // the domain's objects only: no Magento
        ->withSuite(new Suite('domain', [
            'contexts' => [TransformationsContext::class, DomainContext::class],
        ]))
        // the application's command handlers through Magento's DI, with in-memory test doubles: no database
        ->withSuite(new Suite('application', [
            'contexts' => [TransformationsContext::class, ApplicationContext::class],
            'magento' => ['di' => ['features/bootstrap/di/in-memory.xml']],
        ]))
        // the command handlers with Magento's catalog and CSV files: needs the installed Magento
        ->withSuite(new Suite('integration', [
            'contexts' => [TransformationsContext::class, IntegrationContext::class],
            'magento' => ['area' => 'adminhtml'],
        ]))
        // bin/magento: needs the installed Magento
        ->withSuite(new Suite('endtoend', [
            'contexts' => [TransformationsContext::class, EndToEndContext::class],
            'magento' => ['area' => 'adminhtml'],
        ]))
);
