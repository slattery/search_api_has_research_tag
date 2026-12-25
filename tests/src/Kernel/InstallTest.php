<?php

declare(strict_types=1);

namespace Drupal\Tests\search_api_has_research_tag\Kernel;

use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests installing and uninstalling the module.
 */
#[Group('search_api_has_research_tag')]
#[RunTestsInSeparateProcesses]
class InstallTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user'];

  /**
   * Tests that the module installs with its dependencies and uninstalls.
   */
  public function testInstallUninstall(): void {
    $this->installEntitySchema('user');
    $this->installSchema('user', ['users_data']);

    $this->container->get('module_installer')->install(['search_api_has_research_tag']);
    $this->assertTrue(\Drupal::moduleHandler()->moduleExists('search_api_has_research_tag'));
    $this->assertTrue(\Drupal::moduleHandler()->moduleExists('search_api'));

    \Drupal::service('module_installer')->uninstall(['search_api_has_research_tag']);
    $this->assertFalse(\Drupal::moduleHandler()->moduleExists('search_api_has_research_tag'));
  }

}
