<?php

/**
 * @file
 * Creates the pages and menu links of the demo site.
 *
 * Run with Drush after a fresh install:
 *
 *   drush php:script scripts/demo-content.php
 *
 * active-drupal runs it through "deploy.install.post" in active-drupal.yml.
 * Environments that start from a copy of production get the content with that
 * copy. Every item has a fixed UUID, so running the script again changes
 * nothing.
 */

declare(strict_types=1);

use Drupal\menu_link_content\Entity\MenuLinkContent;
use Drupal\node\Entity\Node;

$repository = 'https://github.com/radimklaska/active-drupal';
$demo = 'https://github.com/radimklaska/active-drupal-demo';
$wiki = $repository . '/wiki';

$pages = [
  [
    'uuid' => '5f0c1d0e-6a53-4b53-9d0e-3b1a52f5c001',
    'title' => 'Drupal on shared hosting, deployed like on a platform',
    'alias' => '/home',
    'menu' => NULL,
    'body' => <<<HTML
<p><strong>active-drupal</strong> is an open source toolkit that runs Drupal sites on low-cost shared hosting with the workflow of a managed platform: every change goes through Git, every environment is built the same way, and every deploy can be undone.</p>
<p>It is written for <a href="https://www.active24.cz/">Active24</a> web hosting and works on any host that offers SSH, PHP and a MySQL or MariaDB database.</p>
<h2>What you get</h2>
<ul>
  <li><strong>Deploys from Git.</strong> GitHub Actions builds the site with Composer and uploads a complete release. The switch to it takes a moment, and a release that fails its check is rolled back by itself.</li>
  <li><strong>Environments.</strong> Production, a development site that follows the main branch, and a preview site for each pull request.</li>
  <li><strong>Backups.</strong> A snapshot of the database before each deploy, scheduled backups of database and files, and an optional second copy outside the hosting.</li>
  <li><strong>Safe copies of production.</strong> Development and preview sites start from a copy of production with personal data removed.</li>
  <li><strong>Drupal practice built in.</strong> Exported configuration, <code>drush deploy</code>, Configuration Split, settings per environment, and DDEV on your own machine.</li>
</ul>
<p>This website is the demonstration. It is a small Drupal 11 site that is deployed and operated with active-drupal, and the line at the bottom of each page tells which release you are looking at.</p>
<p><a href="/how-it-works">How it works</a> · <a href="/get-started">Get started</a> · <a href="$repository">Source code</a></p>
HTML,
  ],
  [
    'uuid' => '5f0c1d0e-6a53-4b53-9d0e-3b1a52f5c002',
    'title' => 'How it works',
    'alias' => '/how-it-works',
    'menu' => ['uuid' => '8d2b7a3c-1f4e-4c6a-8e2f-7a9b3c4d5001', 'weight' => 0],
    'body' => <<<HTML
<p>The hosting never runs Composer or Git. A release is built where there is room for it, on a GitHub Actions runner, and arrives on the host complete.</p>
<h2>One deploy, step by step</h2>
<ol>
  <li><strong>Build.</strong> The workflow checks out the commit and runs <code>composer install --no-dev</code>. This job has no access to the hosting.</li>
  <li><strong>Upload.</strong> A second job copies the release over SSH into a new directory next to the previous releases. Files that did not change are linked from the release before, so an upload is small and fast.</li>
  <li><strong>Snapshot.</strong> The database of the environment is dumped, so the deploy can be undone together with its data.</li>
  <li><strong>Switch.</strong> One link is pointed at the new release. Visitors see either the old site or the new one, never half of each.</li>
  <li><strong>Update.</strong> <code>drush deploy</code> runs database updates and imports the exported configuration.</li>
  <li><strong>Check.</strong> The site is requested over HTTPS. If it does not answer as expected, the previous release and the snapshot are put back.</li>
  <li><strong>Tidy up.</strong> Releases older than the last few are removed.</li>
</ol>
<h2>What lives where</h2>
<ul>
  <li><strong>In the repository:</strong> the code, the exported configuration and one file, <code>active-drupal.yml</code>, that describes the project.</li>
  <li><strong>In GitHub secrets:</strong> the SSH key for deploys and, on Active24, a key for the hosting API that creates the databases.</li>
  <li><strong>On the host only:</strong> database passwords, the hash salt and the backup password. They are created there and never leave.</li>
</ul>
<p>The reusable workflows and the command line tool are in <a href="$repository">one repository</a>. A project adds a few short workflow files that call them. <a href="$demo">The repository of this site</a> is an example.</p>
HTML,
  ],
  [
    'uuid' => '5f0c1d0e-6a53-4b53-9d0e-3b1a52f5c003',
    'title' => 'Environments',
    'alias' => '/environments',
    'menu' => ['uuid' => '8d2b7a3c-1f4e-4c6a-8e2f-7a9b3c4d5002', 'weight' => 1],
    'body' => <<<HTML
<p>All environments of a project share one hosting account. Each has its own code, database, files and address.</p>
<h2>Production</h2>
<p>The public site, on the domain itself. It is deployed by hand from the main branch, so going live is a decision and not a side effect of a merge. The exception is the daily update of Drupal and its modules, which goes live by itself when the browser tests pass. Configuration is read-only in its user interface: changes arrive with deploys.</p>
<h2>Development</h2>
<p>A site on <code>dev.</code> in front of the domain that follows the main branch. Every push to main is deployed there, which shows the next production release before it is one.</p>
<h2>Previews</h2>
<p>A site for each pull request, on <code>pr-&lt;number&gt;.</code> in front of the domain. It is created when the pull request opens, updated with each push and removed when the pull request closes. Previews are made for branches of the repository itself, never for forks.</p>
<h2>Kept apart from production</h2>
<ul>
  <li>Every environment that is not production asks for a user name and a password and tells search engines to stay away.</li>
  <li>They start from a copy of production in which e-mail addresses and passwords were replaced.</li>
  <li>Mail they would send is collected and not sent.</li>
  <li>Uploaded files that a copy lacks are fetched from production when a page needs them.</li>
</ul>
HTML,
  ],
  [
    'uuid' => '5f0c1d0e-6a53-4b53-9d0e-3b1a52f5c004',
    'title' => 'Backups and recovery',
    'alias' => '/backups',
    'menu' => ['uuid' => '8d2b7a3c-1f4e-4c6a-8e2f-7a9b3c4d5003', 'weight' => 2],
    'body' => <<<HTML
<p>A site can be lost to a bad deploy, to a mistake in the administration or to the hosting itself. There is an answer to each.</p>
<h2>Before every deploy</h2>
<p>The database is dumped before a release goes live. When the deploy fails, the dump and the previous release are put back without anybody asking. A rollback by hand can do the same later.</p>
<h2>Every night</h2>
<p>Production's database and uploaded files go into an encrypted, deduplicated backup repository made with <a href="https://restic.net/">restic</a>. A week of daily, a month of weekly and half a year of monthly backups are kept by default.</p>
<h2>Outside the hosting</h2>
<p>A backup that sits next to the site is lost together with it. Each backup can be copied to S3-compatible storage such as Backblaze B2, encrypted before it leaves the host. This demonstration has that copy turned off.</p>
<h2>Getting data back</h2>
<p>Restore, rollback and the other operations are started from the Actions tab of the repository. Operations that replace data ask you to type the name of the environment first, close the site to visitors while they work and keep a safety copy of what they replace.</p>
<p>A daily check fails loudly when the newest backup is too old, when production does not answer or when its certificate is about to expire.</p>
HTML,
  ],
  [
    'uuid' => '5f0c1d0e-6a53-4b53-9d0e-3b1a52f5c005',
    'title' => 'Get started',
    'alias' => '/get-started',
    'menu' => ['uuid' => '8d2b7a3c-1f4e-4c6a-8e2f-7a9b3c4d5004', 'weight' => 3],
    'body' => <<<HTML
<p>You need a Composer-based Drupal project in a GitHub repository and a hosting account with SSH access.</p>
<ol>
  <li>Add the toolkit to the project: <code>composer require radimklaska/active-drupal</code></li>
  <li>Let it add its files: <code>vendor/bin/active-drupal init</code>. You get <code>active-drupal.yml</code>, four short workflows and a DDEV command.</li>
  <li>Describe the project in <code>active-drupal.yml</code>: its name, its domain and the PHP version of the host.</li>
  <li>Give the repository an SSH key that may log in to the hosting, as GitHub secrets.</li>
  <li>Push. The development site is installed from the exported configuration, and production follows when you start its deploy.</li>
</ol>
<p>The <a href="$wiki">documentation</a> covers each step, the set-up of an Active24 account and every setting.</p>
<h2>Source code</h2>
<ul>
  <li><a href="$repository">active-drupal</a>: the toolkit and its reusable workflows</li>
  <li><a href="$demo">active-drupal-demo</a>: this website</li>
</ul>
<p>Both are free software under the GNU General Public License, version 2 or later.</p>
HTML,
  ],
];

$nodes = \Drupal::entityTypeManager()->getStorage('node');
$links = \Drupal::entityTypeManager()->getStorage('menu_link_content');
$aliases = \Drupal::entityTypeManager()->getStorage('path_alias');
$created = 0;

foreach ($pages as $page) {
  if ($nodes->loadByProperties(['uuid' => $page['uuid']]) !== []) {
    continue;
  }
  $node = Node::create([
    'type' => 'page',
    'uuid' => $page['uuid'],
    'title' => $page['title'],
    'uid' => 1,
    'status' => 1,
    'body' => ['value' => $page['body'], 'format' => 'basic_html'],
  ]);
  $node->save();
  $aliases->create(['path' => '/node/' . $node->id(), 'alias' => $page['alias'], 'langcode' => 'en'])->save();
  if ($page['menu'] !== NULL) {
    MenuLinkContent::create([
      'uuid' => $page['menu']['uuid'],
      'title' => $page['title'],
      'link' => ['uri' => 'entity:node/' . $node->id()],
      'menu_name' => 'main',
      'weight' => $page['menu']['weight'],
    ])->save();
  }
  $created++;
}

$footer = [
  ['uuid' => '8d2b7a3c-1f4e-4c6a-8e2f-7a9b3c4d5101', 'title' => 'Source code', 'uri' => $repository, 'weight' => 0],
  ['uuid' => '8d2b7a3c-1f4e-4c6a-8e2f-7a9b3c4d5102', 'title' => 'Documentation', 'uri' => $wiki, 'weight' => 1],
  ['uuid' => '8d2b7a3c-1f4e-4c6a-8e2f-7a9b3c4d5103', 'title' => 'Source of this site', 'uri' => $demo, 'weight' => 2],
];
foreach ($footer as $link) {
  if ($links->loadByProperties(['uuid' => $link['uuid']]) !== []) {
    continue;
  }
  MenuLinkContent::create([
    'uuid' => $link['uuid'],
    'title' => $link['title'],
    'link' => ['uri' => $link['uri']],
    'menu_name' => 'footer',
    'weight' => $link['weight'],
  ])->save();
  $created++;
}

print $created === 0 ? "The demo content is already there.\n" : "Created $created items of demo content.\n";
