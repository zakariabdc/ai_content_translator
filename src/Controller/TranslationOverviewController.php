<?php

namespace Drupal\ai_content_translator\Controller;

use Drupal\content_translation\Controller\ContentTranslationController;
use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Url;

/**
 * Adds an "AI translation" column to the node translations overview.
 *
 * The column shows a button on every target-language row without a
 * translation. Regenerating an existing translation requires the explicit
 * overwrite confirmation on the bulk form. Wired to the node overview route
 * by \Drupal\ai_content_translator\Routing\RouteSubscriber.
 */
class TranslationOverviewController extends ContentTranslationController {

  /**
   * {@inheritdoc}
   */
  public function overview(RouteMatchInterface $route_match, $entity_type_id = NULL) {
    $build = parent::overview($route_match, $entity_type_id);

    $entity = $route_match->getParameter($entity_type_id);
    if (!$entity instanceof ContentEntityInterface || empty($build['content_translation_overview']['#rows'])) {
      return $build;
    }

    // The AI translate link targets a route that requires the "translate content
    // with ai" permission, so only render it for users who have it. The cache
    // context makes the rendered table vary by permission, so it is never shared
    // between users who can and cannot translate.
    $build['#cache']['contexts'][] = 'user.permissions';
    if (!$this->currentUser()->hasPermission('translate content with ai')) {
      return $build;
    }

    $original = $entity->getUntranslated()->language()->getId();
    $header = &$build['content_translation_overview']['#header'];
    $rows = &$build['content_translation_overview']['#rows'];
    $header[] = $this->t('AI translation');

    // Core builds one row per configurable language, in language-manager order.
    $index = 0;
    foreach ($this->languageManager()->getLanguages() as $language) {
      if (!isset($rows[$index])) {
        $index++;
        continue;
      }
      $langcode = $language->getId();
      if ($langcode === $original || $language->isLocked()) {
        $rows[$index][] = ['data' => ['#markup' => '']];
      }
      else {
        if ($entity->hasTranslation($langcode)) {
          $rows[$index][] = ['data' => ['#markup' => '']];
        }
        else {
          $rows[$index][] = [
            'data' => [
              '#type' => 'link',
              '#title' => $this->t('Translate (AI)'),
              '#url' => Url::fromRoute('ai_content_translator.node_translate', [
                'node' => $entity->id(),
                'target' => $langcode,
              ]),
              '#attributes' => ['class' => ['button', 'button--small']],
            ],
          ];
        }
      }
      $index++;
    }

    return $build;
  }

}
