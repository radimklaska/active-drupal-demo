<?php

declare(strict_types=1);

namespace Drupal\demo_site\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Site\Settings;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;

/**
 * Tells visitors which release of the site they are looking at.
 *
 * active-drupal describes the environment in $settings['active_drupal']. The
 * setting is missing where the site does not run from a deployed release, for
 * example on a developer's machine.
 */
#[Block(
  id: 'demo_site_deployment_info',
  admin_label: new TranslatableMarkup('Deployment info'),
  category: new TranslatableMarkup('Demo site'),
)]
final class DeploymentInfoBlock extends BlockBase {

  private const REPOSITORY = 'https://github.com/radimklaska/active-drupal-demo';

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $deployment = Settings::get('active_drupal');
    if (!is_array($deployment) || empty($deployment['release'])) {
      return [
        '#markup' => $this->t('This copy of the site does not run from a deployed release.'),
      ];
    }

    $release = (string) $deployment['release'];
    $build = [
      '#type' => 'inline_template',
      '#template' => '{{ "Environment"|t }}: <strong>{{ environment }}</strong> · {{ "Release"|t }}: <code>{{ release }}</code>{% if commit_url %} · <a href="{{ commit_url }}">{{ "source of this release"|t }}</a>{% endif %} · PHP {{ php }}',
      '#context' => [
        'environment' => (string) ($deployment['environment'] ?? ''),
        'release' => $release,
        'commit_url' => NULL,
        // Major and minor version only: enough to see what the host runs.
        'php' => PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION,
      ],
    ];
    // A release is named after the time it was built and the commit it was built from.
    if (preg_match('/^\d{8}-\d{6}-([0-9a-f]{7,40})$/', $release, $matches) === 1) {
      $build['#context']['commit_url'] = Url::fromUri(self::REPOSITORY . '/commit/' . $matches[1])->toString();
    }

    // The text changes with a deploy only, and every deploy rebuilds the caches.
    return $build;
  }

}
