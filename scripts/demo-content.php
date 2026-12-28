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
 * nothing that exists; it only creates what is missing.
 *
 * Sites that already have the content do not get changes made here to existing
 * pages. Those need a function in web/modules/custom/demo_site/demo_site.deploy.php,
 * which "drush deploy" runs once on every site.
 */

declare(strict_types=1);

use Drupal\menu_link_content\Entity\MenuLinkContent;
use Drupal\node\Entity\Node;

$repository = 'https://github.com/radimklaska/active-drupal';
$demo = 'https://github.com/radimklaska/active-drupal-demo';
$wiki = $repository . '/wiki';

// A menu link can have a shorter title than its page. Olivero folds the main
// menu behind a button when its items do not fit on one line.
$pages = [
  [
    'uuid' => '5f0c1d0e-6a53-4b53-9d0e-3b1a52f5c001',
    'title' => 'Drupal on shared hosting, deployed like on a platform',
    'alias' => '/home',
    'menu' => NULL,
    'body' => <<<HTML
<p><strong>active-drupal</strong> is an open source toolkit that runs Drupal sites on low-cost shared hosting with the workflow of a managed platform: every change goes through Git, every environment is built the same way, and every deploy can be undone.</p>
<p>It is written for <a href="https://www.active24.cz/?ref=NT4vHVwwRw">Active24</a> web hosting and works on any host that offers SSH, PHP and a MySQL or MariaDB database.</p>
<h2>What you get</h2>
<ul>
  <li><strong>Deploys from Git.</strong> GitHub Actions builds the site with Composer and uploads a complete release. The switch to it takes a moment, and a release that fails its check is rolled back by itself.</li>
  <li><strong>Environments.</strong> Production is the main branch, the development site is the dev branch, and each pull request gets a preview site.</li>
  <li><strong>Backups.</strong> A snapshot of the database before each deploy, scheduled backups of database and files, and an optional second copy outside the hosting.</li>
  <li><strong>Automatic updates.</strong> New versions of Drupal core, modules and other packages are looked for every day. Security fixes and minor versions go live when the browser tests of the site pass. <a href="/automatic-updates">See them at work</a>.</li>
  <li><strong>Browser tests.</strong> New projects come with Playwright set up and two starter tests. Every pull request and every update is tested in a browser. <a href="/automatic-updates#tests">What the tests check</a>.</li>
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
<p>The public site, on the domain itself. It serves what is on the main branch. Merging the dev branch into main puts a release live, so the history of main tells what went live and when. Urgent fixes start from main and go back to it. An automatic update of Drupal and its modules does the same by itself when the browser tests pass. Configuration is read-only in its user interface: changes arrive with deploys.</p>
<h2>Development</h2>
<p>A site on <code>dev.</code> in front of the domain that serves what is on the dev branch. Pull requests are merged there first, which shows the next release before it goes live.</p>
<h2>Previews</h2>
<p>A site for each pull request, on <code>pr-&lt;number&gt;.</code> in front of the domain. It is created when the pull request opens, updated with each push and removed when the pull request closes. Previews are made for branches of the repository itself, never for forks.</p>
<h2>Kept apart from production</h2>
<ul>
  <li>Every environment that is not production tells search engines to stay away. By default it also asks for a user name and a password. This demonstration has that turned off, so anyone can look at its development site and previews.</li>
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
    'menu' => ['uuid' => '8d2b7a3c-1f4e-4c6a-8e2f-7a9b3c4d5003', 'title' => 'Backups', 'weight' => 2],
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
    'uuid' => '5f0c1d0e-6a53-4b53-9d0e-3b1a52f5c006',
    'title' => 'Automatic updates',
    'alias' => '/automatic-updates',
    'menu' => ['uuid' => '8d2b7a3c-1f4e-4c6a-8e2f-7a9b3c4d5005', 'title' => 'Updates', 'weight' => 3],
    'body' => <<<HTML
<p>This website keeps itself up to date. New versions of Drupal core, its modules and all other Composer packages are found, tested and put live by GitHub Actions, and all of it happens in public.</p>
<h2>See it at work</h2>
<ul>
  <li><a href="$demo/pulls?q=is%3Apr+is%3Aclosed">Closed pull requests</a>: the work that has been done, updates included</li>
  <li><a href="$demo/pull/4">The first automatic update</a>: which packages changed, and from which version to which</li>
  <li><a href="$demo/pulls">Open pull requests</a>: what is being worked on, often nothing</li>
  <li><a href="$demo/actions">GitHub Actions</a>: every check, update, deploy and backup operation that ran</li>
  <li><a href="$demo/actions/workflows/updates.yml">The Updates workflow</a>: the runs that look for new versions</li>
  <li><a href="$demo">The repository of this site</a></li>
</ul>
<h2>When it runs</h2>
<p>The daily run is there to keep the site up to date. It starts at 10:00 Prague time, during office hours, so that somebody is around to pick up any problems.</p>
<p>A second run installs security fixes only. It starts every Wednesday at 22:30 UTC, half an hour after the <a href="https://www.drupal.org/drupal-security-team/security-release-numbers-and-release-timing">weekly window for Drupal security releases</a> closes, so that a fix does not wait for the morning.</p>
<h2>What happens in a run</h2>
<ol>
  <li><strong>Look.</strong> The Updates workflow asks Composer for new versions. When there are none, it stops here.</li>
  <li><strong>Propose.</strong> The new versions go into a pull request that lists every package that changes.</li>
  <li><strong>Test.</strong> The site is installed from scratch with the new versions, and <a href="#tests">Playwright tests</a> use it in a real browser.</li>
  <li><strong>Merge.</strong> When everything passes, the pull request is merged without anybody asking.</li>
  <li><strong>Deploy.</strong> Production gets the update. Then it is merged into the dev branch and deployed to the development site. Unfinished work on dev never goes live with an update. Each deploy takes a snapshot of the database before the switch, and a release that fails its check is rolled back.</li>
</ol>
<h2>When a test fails</h2>
<p>When the updates fail together, the security fixes are tried again on their own, so that nothing else holds them back.</p>
<p>What fails is not merged and not deployed. The pull request stays open for a person to look at, and the site keeps running the versions it has.</p>
<h2 id="tests">The tests that decide</h2>
<p>No person looks at a security fix or a minor version before it goes live, so the <a href="https://playwright.dev/">Playwright</a> tests decide. They open the site in a browser and do what visitors and editors do. They run for every pull request as well, always on a copy of the site that is installed just for them and never on production.</p>
<h3>Out of the box</h3>
<p>A new project gets this from active-drupal:</p>
<ul>
  <li>Playwright, set up in <code>tests/playwright</code>, for GitHub Actions and for DDEV on your own machine</li>
  <li>Checks for every pull request that install the site in an empty database and run the tests</li>
  <li><a href="$repository/blob/main/templates/project/tests/playwright/specs/starter.spec.ts">Two starter tests</a>: the front page opens without errors, and an administrator can sign in and open the status report</li>
  <li>A report with screenshots and a recording of each step when a test fails</li>
</ul>
<p>The starter tests fit any Drupal site, so they say little about yours. Automatic updates stay inactive until the project has tests of its own.</p>
<h3>What this site adds</h3>
<p><a href="$demo/tree/main/tests/playwright/specs">The tests of this site</a> are an example of what a project writes for itself. They check that:</p>
<ul>
  <li>every page opens complete and without errors, and the menu works on a desktop and on a phone</li>
  <li>the links to the source code and the documentation lead to the right place</li>
  <li>an editor can write, change and delete a page, and visitors see each step</li>
  <li>visitors cannot read unpublished pages, register or open the administration</li>
</ul>
<h2>What stays with people</h2>
<p>New major versions can change how a site works, so they never merge themselves. Each gets a pull request of its own with the test results and a preview, and waits for a person. When a module does not support the new version yet, an issue names it.</p>
<p>Every pull request that is not an update waits for a person, too.</p>
<p>New projects that use <a href="$repository">active-drupal</a> have automatic updates turned on. A project can turn off the merging, or the updates altogether, in <code>active-drupal.yml</code>.</p>
HTML,
  ],
  [
    'uuid' => '5f0c1d0e-6a53-4b53-9d0e-3b1a52f5c005',
    'title' => 'Get started',
    'alias' => '/get-started',
    'menu' => ['uuid' => '8d2b7a3c-1f4e-4c6a-8e2f-7a9b3c4d5004', 'weight' => 4],
    'body' => <<<HTML
<p>You need a Composer-based Drupal project in a GitHub repository and a hosting account with SSH access.</p>
<ol>
  <li>Add the toolkit to the project: <code>composer require radimklaska/active-drupal</code></li>
  <li>Let it add its files: <code>vendor/bin/active-drupal init</code>. You get <code>active-drupal.yml</code>, five short workflows, starter browser tests and a DDEV command.</li>
  <li>Describe the project in <code>active-drupal.yml</code>: its name, its domain and the PHP version of the host.</li>
  <li>Give the repository an SSH key that may log in to the hosting, as GitHub secrets.</li>
  <li>Push the dev branch. The development site is installed from the exported configuration. Production follows when you merge dev into main.</li>
  <li>Add <a href="/automatic-updates#tests">browser tests</a> for what your site must be able to do. They turn on the <a href="/automatic-updates">automatic updates</a>.</li>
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
      'title' => $page['menu']['title'] ?? $page['title'],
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
