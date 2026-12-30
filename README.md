# active-drupal-demo

A small Drupal 11 site that is deployed and operated with
[active-drupal](https://github.com/radimklaska/active-drupal), a toolkit that
runs Drupal on low-cost shared hosting with a Git-driven workflow.

The site is the demonstration of the toolkit and a working example of a
project that uses it:

| Environment | Address | Deployed |
|---|---|---|
| Production | <https://active24drupal.demo.klaska.net> | on every push to `main` |
| Development | <https://dev.active24drupal.demo.klaska.net> | on every push to `dev` |
| Previews | `https://pr-<number>.active24drupal.demo.klaska.net` | for every pull request from a branch of this repository |

The [Deployments page](https://github.com/radimklaska/active-drupal-demo/deployments)
of this repository shows which of them are active, with the commit that is live
and since when.

Development and preview sites are open to everybody: `protect` in
`active-drupal.yml` turns off the password that active-drupal asks for by
default. They hold sanitized data and tell search engines to stay away.

## What is in the repository

| Path | What it is |
|---|---|
| `active-drupal.yml` | The project as active-drupal sees it: name, domain, environments, backups. |
| `.github/workflows/` | Six short workflows that call the reusable workflows of the toolkit. |
| `composer.json`, `composer.lock` | Drupal core, the contributed modules and the toolkit. |
| `config/sync/` | The exported configuration, imported on every deploy. |
| `config/splits/` | What differs between production (`prod`) and everything else (`nonprod`). |
| `web/sites/default/settings.php` | Settings shared by all environments. It includes the settings of the toolkit. |
| `web/modules/custom/demo_site/` | A block that shows which release a page was served from. |
| `scripts/demo-content.php` | Creates the pages and menu links after a fresh install. |
| `web/modules/custom/demo_site/demo_site.deploy.php` | Brings changes of that content to sites that already exist. |
| `tests/playwright/` | Browser tests. Every pull request has to pass them. |
| `.ddev/` | The local development environment. |

The site uses core's Standard profile, the Olivero theme and these contributed
modules: Configuration Split, Environment Indicator, Stage File Proxy (not on
production) and Configuration Read-only (production only). Visitors cannot
register and there are no comments or contact forms.

Core modules that the site does not use are uninstalled. Field UI and Views UI are
in the `nonprod` split: configuration on production changes through deployments
only, so their screens have no use there.

## Working on the site

You need [DDEV](https://ddev.com/).

```bash
git clone https://github.com/radimklaska/active-drupal-demo.git
cd active-drupal-demo
ddev start
ddev composer install
ddev exec vendor/bin/active-drupal drush:local -- site:install standard
ddev exec vendor/bin/active-drupal drush:local -- php:script vendor/radimklaska/active-drupal/drupal/align-site-uuid.php
ddev exec vendor/bin/active-drupal drush:local -- deploy
ddev exec vendor/bin/active-drupal drush:local -- config:import
ddev exec vendor/bin/active-drupal drush:local -- php:script scripts/demo-content.php
ddev launch
```

Those are the steps a new environment on the hosting goes through as well.
`drush:local` takes the usual Drush commands. Drush 15 has no `drush` program any
more, so `ddev drush` does not work here.
People with SSH access to the hosting can start from the sanitized copy of
production instead: see `ddev pull-sanitized --help`.

After changing configuration in the user interface, export it and commit the
result:

```bash
ddev exec vendor/bin/active-drupal drush:local -- config:export
```

The browser tests need Node.js. They run against the DDEV site, or against
`BASE_URL`:

```bash
cd tests/playwright
npm ci
npx playwright install chromium
DRUPAL_ADMIN_USER=admin DRUPAL_ADMIN_PASSWORD=... npx playwright test
```

They create and delete pages, so do not give them the password of production.

## How a change goes live

1. Open a pull request to `dev`. The checks run, and a preview site is built for it.
2. Merge it. The development site is updated.
3. When `dev` is ready to go live, open a pull request from `dev` to `main` and
   merge it with a merge commit, not squash or rebase. Production is updated.

An urgent fix takes a branch from `main` and a pull request back to `main`. The
next daily **Updates** run merges it into `dev`.

So `main` is what is live, and its history says what went live and when:

```bash
git log --first-parent main
```

After a rollback with the **Operations** workflow, revert the change on `main`
as well: Git does not know about the rollback, and the next deploy would undo
it. The daily **Watchdog** run fails while a site does not serve its branch.

Updates work like an urgent fix, by themselves. Every day at 10:00 (Europe/Prague) the
**Updates** workflow looks for new versions of Drupal core, the modules and all
other Composer packages. It opens a pull request with them, and when the checks
and the browser tests pass it merges the pull request into `main` and deploys
production. Then it merges `main` into `dev` and deploys development, so nothing
unfinished on `dev` goes live with an update. When a test
fails, the pull request stays open. Every Wednesday at 22:30 UTC, right after
Drupal's weekly security releases, it does the same with security fixes only.
New major versions get a pull request of their own to `dev` that waits for a person.
`updates` in `active-drupal.yml` turns this down or off.

Backups, restores, rollbacks and the other operations are started from the
**Operations** workflow. The **Watchdog** workflow checks the environments
once a day.

The **Notifications** workflow reports to two Discord channels: failures, what
waits for a person and deploys to production go to the priority channel, all
other deploys and updates to the normal one.

## How this project was set up

The steps are the ones from
[Getting started](https://github.com/radimklaska/active-drupal/wiki/Getting-started):

1. `composer create-project drupal/recommended-project`, then
   `composer require drush/drush radimklaska/active-drupal` and the modules.
2. `"radimklaska/active-drupal"` added to
   `extra.drupal-scaffold.allowed-packages` in `composer.json`.
3. `vendor/bin/active-drupal init`, then `active-drupal.yml` filled in.
4. On the hosting: SSH access turned on, the public half of a deploy key
   added, a wildcard certificate issued for the domain.
5. These repository secrets:

   | Secret | What it holds |
   |---|---|
   | `DEPLOY_SSH_HOST`, `DEPLOY_SSH_PORT`, `DEPLOY_SSH_USER` | Where the hosting accepts SSH. |
   | `DEPLOY_SSH_KEY` | The private half of the deploy key. |
   | `DEPLOY_SSH_KNOWN_HOSTS` | The host key of the hosting, so that deploys talk to the right server only. |
   | `ACTIVE24_API_KEY`, `ACTIVE24_API_SECRET` | A key for the hosting API, used to create databases. |
   | `PREVIEW_AUTH` | `user:password` for development and preview sites. Not used while `protect` is off. |
   | `DISCORD_WEBHOOK`, `DISCORD_WEBHOOK_PRIORITY` | The webhooks of the two Discord channels. |

Nothing else is stored outside the hosting: database passwords, the hash salt
and the backup password are created on the host and stay there.

## License

GPL-2.0-or-later, like Drupal.
