<?php

declare(strict_types=1);

namespace Drupal\Tests\search_api_has_research_tag\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;

/**
 * Tests the module's help page and help topic.
 */
#[Group('search_api_has_research_tag')]
#[RunTestsInSeparateProcesses]
class HelpTest extends KernelTestBase {

  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'help',
    'search_api',
    'search_api_has_research_tag',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installConfig(['system', 'user']);
    $this->setUpCurrentUser([], ['access help pages', 'administer search_api']);
  }

  /**
   * Requests a page and returns its HTML.
   */
  protected function getPage(string $path): string {
    $response = $this->container->get('http_kernel')->handle(Request::create($path));
    $this->assertSame(200, $response->getStatusCode());
    return (string) $response->getContent();
  }

  /**
   * Tests that the help page links to the help topic.
   */
  public function testHelpPage(): void {
    $this->assertStringContainsString(
      'href="/admin/help/topic/search_api_has_research_tag.research_news"',
      $this->getPage('/admin/help/search_api_has_research_tag'),
    );
  }

  /**
   * Tests the topic's link, and that it names the processor as the form does.
   */
  public function testHelpTopic(): void {
    $html = $this->getPage('/admin/help/topic/search_api_has_research_tag.research_news');
    $this->assertStringContainsString('Indexing only research news', $html);
    $this->assertStringContainsString('<a href="/admin/config/search/search-api">Search API</a>', $html);
    $definition = $this->container->get('plugin.manager.search_api.processor')
      ->getDefinition('search_api_has_research_tag');
    $this->assertStringContainsString('<em>' . $definition['label'] . '</em>', $html);
  }

}
