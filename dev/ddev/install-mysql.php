<?php

/**
 * Installs Drupal into DDEV's MariaDB database.
 *
 * Core's `dr install` only supports SQLite and Drush has no Drupal 12 release
 * yet, so this mirrors Drupal\Core\Command\InstallCommand::install() with the
 * mysql driver. Run from the project root: ddev exec php scripts/install-mysql.php
 * The admin password is written to .admin-password (mode 600), never printed.
 */

use Drupal\Component\Utility\Crypt;

$root = dirname(__DIR__) . '/web';
chdir($root);
$class_loader = require $root . '/autoload.php';
require_once 'core/includes/install.core.inc';

$password = Crypt::randomBytesBase64(12);
$driver = 'Drupal\\mysql\\Driver\\Database\\mysql';

install_drupal($class_loader, [
    'interactive' => FALSE,
    'site_path' => 'sites/default',
    'parameters' => ['profile' => 'standard', 'langcode' => 'en'],
    'forms' => [
        'install_settings_form' => [
            'driver' => $driver,
            $driver => ['database' => 'db', 'username' => 'db', 'password' => 'db', 'host' => 'db', 'port' => '3306'],
        ],
        'install_configure_form' => [
            'site_name' => 'memorygame-d12',
            'site_mail' => 'admin@example.com',
            'account' => [
                'name' => 'admin',
                'mail' => 'admin@example.com',
                'pass' => ['pass1' => $password, 'pass2' => $password],
            ],
            'enable_update_status_module' => NULL,
            'enable_update_status_emails' => NULL,
        ],
    ],
]);

$file = dirname(__DIR__) . '/.admin-password';
file_put_contents($file, $password . "\n");
chmod($file, 0600);
echo "Installed. Admin user: admin (password in .admin-password)\n";
