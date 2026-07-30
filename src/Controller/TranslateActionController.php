<?php

namespace Drupal\ai_content_translator\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
use Drupal\node\NodeInterface;

/**
 * Runs an AI translation for a single node from the translations overview.
 */
class TranslateActionController extends ControllerBase {

  /**
   * Translates one node into a single target language, then redirects back.
   *
   * @param \Drupal\node\NodeInterface $node
   *   The node to translate.
   * @param string $target
   *   The target langcode.
   */
  public function translate(NodeInterface $node, string $target) {
    $languages = $this->languageManager()->getLanguages();
    $source = $node->getUntranslated()->language()->getId();
    if (!isset($languages[$target]) || $languages[$target]->isLocked() || $target === $source) {
      $this->messenger()->addError($this->t('Invalid target language %lang.', ['%lang' => $target]));
      return $this->redirect('entity.node.content_translation_overview', ['node' => $node->id()]);
    }

    if ($node->hasTranslation($target)) {
      $this->messenger()->addWarning($this->t('This language already has a translation. Use the bulk translation form and explicitly select overwrite to regenerate it.'));
      return $this->redirect('entity.node.content_translation_overview', ['node' => $node->id()]);
    }

    batch_set([
      'title' => $this->t('Translating %label into @lang', [
        '%label' => $node->label(),
        '@lang' => $languages[$target]->getName(),
      ]),
      'operations' => [
        ['ai_content_translator_batch_node', [$node->id(), [$target], FALSE]],
      ],
      'finished' => 'ai_content_translator_batch_finished',
    ]);

    return batch_process(Url::fromRoute('entity.node.content_translation_overview', ['node' => $node->id()]));
  }

}
