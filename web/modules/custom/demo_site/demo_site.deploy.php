<?php

/**
 * @file
 * Changes to the content of sites that already exist.
 *
 * "drush deploy" runs each function once per site. New sites get their content
 * from scripts/demo-content.php instead.
 */

declare(strict_types=1);

/**
 * Add the page about automatic updates and mention it on the front page.
 */
function demo_site_deploy_automatic_updates(): string {
  $nodes = \Drupal::entityTypeManager()->getStorage('node');
  $found = $nodes->loadByProperties(['uuid' => '5f0c1d0e-6a53-4b53-9d0e-3b1a52f5c001']);
  $front = reset($found);
  if ($front === FALSE) {
    // A new site: the script runs after this and creates everything.
    return 'There is no demo content to change yet.';
  }

  // Creates the pages and menu links that are missing.
  require dirname(DRUPAL_ROOT) . '/scripts/demo-content.php';

  // Make room for the new link in the main menu and put it before "Get started".
  $links = \Drupal::entityTypeManager()->getStorage('menu_link_content');
  foreach ($links->loadByProperties(['uuid' => '8d2b7a3c-1f4e-4c6a-8e2f-7a9b3c4d5003', 'title' => 'Backups and recovery']) as $link) {
    $link->set('title', 'Backups')->save();
  }
  foreach ($links->loadByProperties(['uuid' => '8d2b7a3c-1f4e-4c6a-8e2f-7a9b3c4d5004', 'weight' => 3]) as $link) {
    $link->set('weight', 4)->save();
  }

  $body = $front->get('body')->value;
  if (str_contains($body, '/automatic-updates')) {
    return 'The front page mentions automatic updates already.';
  }
  // Only this item is added, so edits made on the site are kept.
  $next = '<li><strong>Safe copies of production.';
  if (!str_contains($body, $next)) {
    return 'The list on the front page was changed by hand. Mention automatic updates there yourself.';
  }
  $item = '<li><strong>Automatic updates.</strong> New versions of Drupal core, modules and other packages are looked for every day. They go live when the browser tests of the site pass. <a href="/automatic-updates">See them at work</a>.</li>';
  $front->get('body')->value = str_replace($next, $item . "\n  " . $next, $body);
  $front->setNewRevision();
  $front->setRevisionLogMessage('Mention automatic updates.');
  $front->setRevisionCreationTime(\Drupal::time()->getRequestTime());
  $front->save();
  return 'Added automatic updates to the front page.';
}

/**
 * Say that development and preview sites do not ask for a password anymore.
 */
function demo_site_deploy_open_previews(): string {
  $nodes = \Drupal::entityTypeManager()->getStorage('node');
  $found = $nodes->loadByProperties(['uuid' => '5f0c1d0e-6a53-4b53-9d0e-3b1a52f5c003']);
  $page = reset($found);
  if ($page === FALSE) {
    return 'There is no demo content to change yet.';
  }

  $before = '<li>Every environment that is not production asks for a user name and a password and tells search engines to stay away.</li>';
  $after = '<li>Every environment that is not production tells search engines to stay away. By default it also asks for a user name and a password. This demonstration has that turned off, so anyone can look at its development site and previews.</li>';
  $body = $page->get('body')->value;
  if (str_contains($body, $after)) {
    return 'The page about environments is up to date already.';
  }
  if (!str_contains($body, $before)) {
    return 'The page about environments was changed by hand. Mention there yourself that previews have no password.';
  }
  $page->get('body')->value = str_replace($before, $after, $body);
  $page->setNewRevision();
  $page->setRevisionLogMessage('Development and preview sites are open to everybody.');
  $page->setRevisionCreationTime(\Drupal::time()->getRequestTime());
  $page->save();
  return 'Updated the page about environments.';
}
