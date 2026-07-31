<?php

namespace Drupal\ai_content_translator\Hook;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Language\LanguageManagerInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;

/**
 * Hook implementations for AI Content Translator.
 */
class AiContentTranslatorHooks {

  use StringTranslationTrait;

  public function __construct(
    protected AccountInterface $currentUser,
    protected LanguageManagerInterface $languageManager,
  ) {}

  /**
   * Implements hook_help().
   */
  #[Hook('help')]
  public function help(string $route_name, RouteMatchInterface $route_match): ?string {
    if ($route_name !== 'help.page.ai_content_translator') {
      return NULL;
    }

    $settings = Url::fromRoute('ai_content_translator.settings')->toString();
    $run = Url::fromRoute('ai_content_translator.run')->toString();

    $output = '';
    $output .= '<h3>' . $this->t('About') . '</h3>';
    $output .= '<p>' . $this->t('AI Content Translator translates content entities (including referenced Paragraphs), taxonomy terms and interface strings into your site&#039;s languages using any OpenAI-compatible API, while preserving human translations.') . '</p>';
    $output .= '<h3>' . $this->t('Uses') . '</h3>';
    $output .= '<dl>';
    $output .= '<dt>' . $this->t('Configuring the connection') . '</dt>';
    $output .= '<dd>' . $this->t('On the <a href=":settings">settings page</a>, set the API endpoint, model, token and translation prompt. The token is stored in State; a settings.php value takes precedence for production.', [':settings' => $settings]) . '</dd>';
    $output .= '<dt>' . $this->t('Translating a single node') . '</dt>';
    $output .= '<dd>' . $this->t('Edit a node and use the "Translate with AI" box, or use the "AI translation" column on the node&#039;s Translations tab.') . '</dd>';
    $output .= '<dt>' . $this->t('Translating in bulk') . '</dt>';
    $output .= '<dd>' . $this->t('Use the <a href=":run">Run translations page</a> to translate a content type, a vocabulary, or the interface strings into one or all target languages.', [':run' => $run]) . '</dd>';
    $output .= '<dt>' . $this->t('Preserving human translations') . '</dt>';
    $output .= '<dd>' . $this->t('The module fingerprints the translations it generates. A translation authored or edited by a person is never overwritten unless you explicitly choose to regenerate it.') . '</dd>';
    $output .= '</dl>';
    return $output;
  }

  /**
   * Implements hook_form_BASE_FORM_ID_alter() for node forms.
   *
   * Adds a "Translate with AI" box letting editors translate the node into the
   * missing languages when it is saved.
   */
  #[Hook('form_node_form_alter')]
  public function formNodeFormAlter(array &$form, FormStateInterface $form_state, string $form_id): void {
    if (!$this->currentUser->hasPermission('translate content with ai')) {
      return;
    }

    $node = $form_state->getFormObject()->getEntity();
    $node_langcode = $node->language()->getId();

    $options = [];
    foreach ($this->languageManager->getLanguages() as $langcode => $language) {
      if ($langcode !== $node_langcode && !$language->isLocked() && !$node->hasTranslation($langcode)) {
        $options[$langcode] = $language->getName();
      }
    }
    if (!$options) {
      return;
    }

    $form['ai_content_translator'] = [
      '#type' => 'details',
      '#title' => $this->t('Translate with AI'),
      '#group' => 'advanced',
      '#open' => TRUE,
      '#weight' => 1000,
    ];
    $form['ai_content_translator']['ai_translate_langs'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Translate this content into:'),
      '#options' => $options,
    ];
    $form['actions']['submit']['#submit'][] = [static::class, 'nodeSubmit'];
  }

  /**
   * Submit handler: translates a node into the selected languages via a batch.
   */
  public static function nodeSubmit(array &$form, FormStateInterface $form_state): void {
    $langs = array_values(array_filter($form_state->getValue('ai_translate_langs') ?: []));
    if (!$langs) {
      return;
    }
    $node = $form_state->getFormObject()->getEntity();

    batch_set([
      'title' => t('Translating content'),
      'operations' => [
        ['ai_content_translator_batch_node', [$node->id(), $langs, FALSE]],
      ],
      'finished' => 'ai_content_translator_batch_finished',
    ]);
  }

}
