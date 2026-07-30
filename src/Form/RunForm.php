<?php

namespace Drupal\ai_content_translator\Form;

use Drupal\ai_content_translator\AiContentTranslator;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Bulk "Run translations" page.
 *
 * Mirrors the per-node action from the UI for whole content types, vocabularies
 * and interface strings, running each through the Batch API so a progress bar
 * is shown instead of the request timing out.
 */
final class RunForm extends FormBase {

  public function __construct(
    protected AiContentTranslator $translator,
    protected EntityTypeManagerInterface $entityTypeManager,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('ai_content_translator.translator'),
      $container->get('entity_type.manager'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'ai_content_translator_run';
  }

  /**
   * Builds langcode options with an "all target languages" entry.
   */
  protected function languageOptions(): array {
    return ['' => $this->t('All target languages')] + $this->translator->getTargetLanguages();
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $targets = $this->translator->getTargetLanguages();
    if (!$targets) {
      $form['empty'] = [
        '#markup' => $this->t('No target languages are configured. Add a language other than the site default first.'),
      ];
      return $form;
    }

    $form['intro'] = [
      '#markup' => '<p>' . $this->t('Source language: <strong>@src</strong>. Target languages: <strong>@targets</strong>.', [
        '@src' => $this->translator->getSourceLangcode(),
        '@targets' => implode(', ', array_keys($targets)),
      ]) . '</p>',
    ];

    // Content.
    $content_types = ['*' => $this->t('- All content types -')];
    foreach ($this->entityTypeManager->getStorage('node_type')->loadMultiple() as $type) {
      $content_types[$type->id()] = $type->label();
    }
    $form['content'] = [
      '#type' => 'details',
      '#title' => $this->t('Translate content'),
      '#open' => TRUE,
    ];
    $form['content']['content_type'] = [
      '#type' => 'select',
      '#title' => $this->t('Content type'),
      '#options' => $content_types,
      '#empty_option' => $this->t('- Select -'),
    ];
    $form['content']['content_lang'] = [
      '#type' => 'select',
      '#title' => $this->t('Language'),
      '#options' => $this->languageOptions(),
    ];
    $form['content']['content_overwrite'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Overwrite existing translations, including human-authored ones'),
      '#description' => $this->t('Off: only missing translations are created. On: every translation is regenerated. This is destructive and cannot be undone.'),
    ];
    $form['content']['content_submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Translate content'),
      '#submit' => ['::submitContent'],
      '#name' => 'content_submit',
    ];

    // Taxonomy.
    $vocabularies = [];
    foreach ($this->entityTypeManager->getStorage('taxonomy_vocabulary')->loadMultiple() as $vocab) {
      $vocabularies[$vocab->id()] = $vocab->label();
    }
    $form['taxonomy'] = [
      '#type' => 'details',
      '#title' => $this->t('Translate taxonomy'),
      '#open' => TRUE,
      '#access' => (bool) $vocabularies,
    ];
    $form['taxonomy']['vocabulary'] = [
      '#type' => 'select',
      '#title' => $this->t('Vocabulary'),
      '#options' => $vocabularies,
      '#empty_option' => $this->t('- Select -'),
    ];
    $form['taxonomy']['taxo_lang'] = [
      '#type' => 'select',
      '#title' => $this->t('Language'),
      '#options' => $this->languageOptions(),
    ];
    $form['taxonomy']['taxo_overwrite'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Overwrite existing translations, including human-authored ones'),
    ];
    $form['taxonomy']['taxo_submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Translate vocabulary'),
      '#submit' => ['::submitTaxonomy'],
      '#name' => 'taxo_submit',
    ];

    // Interface.
    $form['interface'] = [
      '#type' => 'details',
      '#title' => $this->t('Translate interface'),
      '#open' => TRUE,
    ];
    $form['interface']['interface_lang'] = [
      '#type' => 'select',
      '#title' => $this->t('Language'),
      '#options' => $this->languageOptions(),
    ];
    $form['interface']['interface_submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Translate interface'),
      '#submit' => ['::submitInterface'],
      '#name' => 'interface_submit',
    ];

    return $form;
  }

  /**
   * Resolves a selected language value to a list of langcodes.
   */
  protected function resolveLangs($value): array {
    if ($value === '' || $value === NULL) {
      return array_keys($this->translator->getTargetLanguages());
    }
    return [$value];
  }

  /**
   * Submit handler: bulk-translate a content type (or all content types).
   */
  public function submitContent(array &$form, FormStateInterface $form_state): void {
    $type = $form_state->getValue('content_type');
    if (!$type) {
      $this->messenger()->addError($this->t('Please select a content type.'));
      return;
    }
    $langs = $this->resolveLangs($form_state->getValue('content_lang'));
    $force = (bool) $form_state->getValue('content_overwrite');

    $all_types = ($type === '*');
    $query = $this->entityTypeManager->getStorage('node')->getQuery()->accessCheck(TRUE);
    if (!$all_types) {
      $query->condition('type', $type);
    }
    $nids = $query->execute();
    if (!$nids) {
      $this->messenger()->addWarning($this->t('No matching content found.'));
      return;
    }

    $operations = [];
    foreach ($nids as $nid) {
      $operations[] = ['ai_content_translator_batch_node', [$nid, $langs, $force]];
    }
    batch_set([
      'title' => $this->t('Translating @count item(s)', ['@count' => count($nids)]),
      'operations' => $operations,
      'finished' => 'ai_content_translator_batch_finished',
    ]);
  }

  /**
   * Submit handler: bulk-translate a vocabulary.
   */
  public function submitTaxonomy(array &$form, FormStateInterface $form_state): void {
    $vid = $form_state->getValue('vocabulary');
    if (!$vid) {
      $this->messenger()->addError($this->t('Please select a vocabulary.'));
      return;
    }
    $langs = $this->resolveLangs($form_state->getValue('taxo_lang'));
    $force = (bool) $form_state->getValue('taxo_overwrite');

    $tids = $this->entityTypeManager->getStorage('taxonomy_term')->getQuery()
      ->condition('vid', $vid)
      ->accessCheck(TRUE)
      ->execute();
    if (!$tids) {
      $this->messenger()->addWarning($this->t('No terms found.'));
      return;
    }

    $operations = [];
    foreach ($tids as $tid) {
      $operations[] = ['ai_content_translator_batch_term', [$tid, $langs, $force]];
    }
    batch_set([
      'title' => $this->t('Translating @count term(s)', ['@count' => count($tids)]),
      'operations' => $operations,
      'finished' => 'ai_content_translator_batch_finished',
    ]);
  }

  /**
   * Submit handler: bulk-translate interface strings.
   */
  public function submitInterface(array &$form, FormStateInterface $form_state): void {
    $langs = $this->resolveLangs($form_state->getValue('interface_lang'));
    $operations = [];
    foreach ($langs as $lang) {
      $operations[] = ['ai_content_translator_batch_interface', [$lang]];
    }
    batch_set([
      'title' => $this->t('Translating interface'),
      'operations' => $operations,
      'finished' => 'ai_content_translator_batch_finished',
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    // Each section has its own submit handler.
  }

}
