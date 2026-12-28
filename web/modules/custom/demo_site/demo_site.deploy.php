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
 * Add the page about automatic updates and bring the other pages up to date.
 */
function demo_site_deploy_automatic_updates(): string {
  $nodes = \Drupal::entityTypeManager()->getStorage('node');
  $front = '5f0c1d0e-6a53-4b53-9d0e-3b1a52f5c001';
  if ($nodes->loadByProperties(['uuid' => $front]) === []) {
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

  // Only these texts are replaced, so other edits made on the site are kept.
  $changes = [
    $front => [
      '<li><strong>Safe copies of production.' => '<li><strong>Automatic updates.</strong> New versions of Drupal core, modules and other packages are looked for every day. They go live when the browser tests of the site pass. <a href="/automatic-updates">See them at work</a>.</li>' . "\n  " . '<li><strong>Browser tests.</strong> New projects come with Playwright set up and two starter tests. Every pull request and every update is tested in a browser. <a href="/automatic-updates#tests">What the tests check</a>.</li>' . "\n  " . '<li><strong>Safe copies of production.',
    ],
    // Environments.
    '5f0c1d0e-6a53-4b53-9d0e-3b1a52f5c003' => [
      '<li>Every environment that is not production asks for a user name and a password and tells search engines to stay away.</li>' => '<li>Every environment that is not production tells search engines to stay away. By default it also asks for a user name and a password. This demonstration has that turned off, so anyone can look at its development site and previews.</li>',
    ],
    // Get started.
    '5f0c1d0e-6a53-4b53-9d0e-3b1a52f5c005' => [
      'You get <code>active-drupal.yml</code>, four short workflows ' => 'You get <code>active-drupal.yml</code>, five short workflows, starter browser tests ',
      '<li>Push. The development site is installed from the exported configuration, and production follows when you start its deploy.</li>' => '<li>Push. The development site is installed from the exported configuration, and production follows when you start its deploy.</li>' . "\n  " . '<li>Add <a href="/automatic-updates#tests">browser tests</a> for what your site must be able to do. They turn on the <a href="/automatic-updates">automatic updates</a>.</li>',
    ],
  ];
  return _demo_site_replace_texts($changes, 'Automatic updates, browser tests and open previews.');
}

/**
 * Describe the security run on Wednesdays and the major updates that wait.
 */
function demo_site_deploy_security_run(): string {
  return _demo_site_replace_texts([
    // Front page.
    '5f0c1d0e-6a53-4b53-9d0e-3b1a52f5c001' => [
      'They go live when the browser tests of the site pass.' => 'Security fixes and minor versions go live when the browser tests of the site pass.',
    ],
    // Environments.
    '5f0c1d0e-6a53-4b53-9d0e-3b1a52f5c003' => [
      'The exception is the daily update of Drupal and its modules, which goes live by itself when the browser tests pass.' => 'The exception is an automatic update of Drupal and its modules, which goes live by itself when the browser tests pass.',
    ],
    // Automatic updates.
    '5f0c1d0e-6a53-4b53-9d0e-3b1a52f5c006' => [
      'the daily runs that look for new versions' => 'the runs that look for new versions',
      '<h2>What happens every day</h2>' => '<h2>When it runs</h2>',
      'so that somebody is around to pick up any problems.</p>' => 'so that somebody is around to pick up any problems.</p>' . "\n" . '<p>A second run installs security fixes only. It starts every Wednesday at 22:30 UTC, half an hour after the <a href="https://www.drupal.org/drupal-security-team/security-release-numbers-and-release-timing">weekly window for Drupal security releases</a> closes, so that a fix does not wait for the morning.</p>' . "\n" . '<h2>What happens in a run</h2>',
      '<p>Nothing is merged and nothing is deployed. The pull request' => '<p>When the updates fail together, the security fixes are tried again on their own, so that nothing else holds them back.</p>' . "\n" . '<p>What fails is not merged and not deployed. The pull request',
      'No person looks at an update before it goes live, so' => 'No person looks at a security fix or a minor version before it goes live, so',
      '<p>Only updates merge themselves. Every other pull request waits for a person.</p>' => '<p>New major versions can change how a site works, so they never merge themselves. Each gets a pull request of its own with the test results and a preview, and waits for a person. When a module does not support the new version yet, an issue names it.</p>' . "\n" . '<p>Every pull request that is not an update waits for a person, too.</p>',
    ],
  ], 'Security run on Wednesdays, major updates wait for a person.');
}

/**
 * Replaces texts on pages. Other edits made on the site are kept.
 *
 * @param array<string, array<string, string>> $changes
 *   New texts by old text, by UUID of the page.
 * @param string $log
 *   What the revisions of the pages say about the change.
 *
 * @return string
 *   What was done, for the output of "drush deploy".
 */
function _demo_site_replace_texts(array $changes, string $log): string {
  $nodes = \Drupal::entityTypeManager()->getStorage('node');
  $messages = [];
  foreach ($changes as $uuid => $texts) {
    $found = $nodes->loadByProperties(['uuid' => $uuid]);
    $page = reset($found);
    if ($page === FALSE) {
      continue;
    }
    $body = $page->get('body')->value;
    foreach ($texts as $before => $after) {
      if (str_contains($body, $after)) {
        continue;
      }
      if (!str_contains($body, $before)) {
        $messages[] = 'Not found on "' . $page->label() . '", change it by hand: ' . $before;
        continue;
      }
      $body = str_replace($before, $after, $body);
    }
    if ($body === $page->get('body')->value) {
      continue;
    }
    $page->get('body')->value = $body;
    $page->setNewRevision();
    $page->setRevisionLogMessage($log);
    $page->setRevisionCreationTime(\Drupal::time()->getRequestTime());
    $page->save();
    $messages[] = 'Updated "' . $page->label() . '".';
  }
  return implode("\n", $messages);
}
