<?php

/**
 * @file
 * Site settings shared by every environment.
 *
 * Nothing in this file is secret and nothing in it depends on where the site
 * runs. Database credentials, the hash salt, file paths and the trusted host
 * names come from the includes at the end:
 *
 * - settings.ddev.php on a developer's machine (written by DDEV),
 * - vendor/radimklaska/active-drupal/drupal/settings.php on the hosting, where
 *   it reads the settings file of the environment the release belongs to.
 */

$databases = [];
$settings['hash_salt'] = '';
$settings['update_free_access'] = FALSE;
$settings['container_yamls'][] = $app_root . '/' . $site_path . '/services.yml';
$settings['file_scan_ignore_directories'] = [
  'node_modules',
  'bower_components',
];
$settings['entity_update_batch_size'] = 50;
$settings['entity_update_backup'] = TRUE;
$settings['migrate_node_migrate_type_classic'] = FALSE;

// Exported configuration lives outside the web root, in config/sync.
$settings['config_sync_directory'] = '../config/sync';

// Local development with DDEV.
if (getenv('IS_DDEV_PROJECT') == 'true' && file_exists(__DIR__ . '/settings.ddev.php')) {
  include __DIR__ . '/settings.ddev.php';
}

// Environment settings on hosts managed by active-drupal.
$active_drupal_settings = $app_root . '/../vendor/radimklaska/active-drupal/drupal/settings.php';
if (file_exists($active_drupal_settings)) {
  include $active_drupal_settings;
}

// Settings of one machine only. Never committed.
if (file_exists(__DIR__ . '/settings.local.php')) {
  include __DIR__ . '/settings.local.php';
}
