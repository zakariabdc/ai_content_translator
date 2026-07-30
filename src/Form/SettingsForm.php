<?php

namespace Drupal\ai_content_translator\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Configures the API credentials, model and translation prompt.
 */
class SettingsForm extends ConfigFormBase {

  /**
   * The state service.
   *
   * @var \Drupal\Core\State\StateInterface
   */
  protected $state;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    // Let the parent wire up config.factory (and typedConfigManager on newer
    // core) so this form works across Drupal 10, 11 and 12 without pinning the
    // constructor signature.
    $instance = parent::create($container);
    $instance->state = $container->get('state');
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return ['ai_content_translator.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'ai_content_translator_settings';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config('ai_content_translator.settings');

    $form['api'] = [
      '#type' => 'details',
      '#title' => $this->t('API connection'),
      '#open' => TRUE,
    ];
    $form['api']['api_endpoint'] = [
      '#type' => 'url',
      '#title' => $this->t('API endpoint'),
      '#description' => $this->t('An OpenAI-compatible chat completions endpoint. Works with OpenAI, Azure OpenAI and local servers (e.g. Ollama, LM Studio, vLLM).'),
      '#default_value' => $config->get('api_endpoint') ?: 'https://api.openai.com/v1/chat/completions',
      '#required' => TRUE,
    ];
    $has_token = (bool) $this->state->get('ai_content_translator.api_token');
    $form['api']['api_token'] = [
      '#type' => 'textarea',
      '#title' => $this->t('API token'),
      '#description' => $has_token
        ? $this->t('A token is currently stored. Enter a new value to replace it, or leave blank to keep it.')
        : $this->t('Stored in State, not exported with configuration.'),
      '#rows' => 2,
      '#default_value' => '',
      '#attributes' => ['autocomplete' => 'off'],
    ];
    $form['api']['api_model'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Model'),
      '#description' => $this->t('For example: gpt-4o-mini, gpt-5-mini, or the model name your endpoint expects.'),
      '#default_value' => $config->get('api_model'),
      '#required' => TRUE,
    ];

    $form['params'] = [
      '#type' => 'details',
      '#title' => $this->t('Optional model parameters'),
      '#description' => $this->t('Leave blank unless your model supports them. reasoning_effort and verbosity apply to the GPT-5 family; temperature applies to most others.'),
    ];
    $form['params']['reasoning_effort'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Reasoning effort'),
      '#description' => $this->t('e.g. minimal, low, medium, high. Sent only when set.'),
      '#default_value' => $config->get('reasoning_effort'),
    ];
    $form['params']['verbosity'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Verbosity'),
      '#description' => $this->t('e.g. low, medium, high. Sent only when set.'),
      '#default_value' => $config->get('verbosity'),
    ];
    $form['params']['temperature'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Temperature'),
      '#description' => $this->t('A number, e.g. 0.2. Sent only when set.'),
      '#default_value' => $config->get('temperature'),
    ];

    $form['prompt'] = [
      '#type' => 'details',
      '#title' => $this->t('Prompt'),
      '#open' => TRUE,
    ];
    $form['prompt']['prompt_template'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Translation prompt template'),
      '#description' => $this->t('Instructions sent to the model. Use the token %token for the target language name. The JSON payload is appended automatically.', ['%token' => '@language']),
      '#rows' => 12,
      '#default_value' => $config->get('prompt_template'),
      '#required' => TRUE,
    ];
    $form['prompt']['glossary'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Preferred translations (glossary)'),
      '#description' => $this->t('Optional JSON keyed by langcode, e.g. {"ar": {"Term": "الترجمة"}}. Applied on top of the prompt. Leave empty to disable.'),
      '#rows' => 6,
      '#default_value' => $config->get('glossary'),
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    parent::validateForm($form, $form_state);

    $temperature = $form_state->getValue('temperature');
    if ($temperature !== '' && !is_numeric($temperature)) {
      $form_state->setErrorByName('temperature', $this->t('Temperature must be a number.'));
    }

    $glossary = $form_state->getValue('glossary');
    if (!empty($glossary)) {
      json_decode($glossary);
      if (json_last_error() !== JSON_ERROR_NONE) {
        $form_state->setErrorByName('glossary', $this->t('The glossary must be valid JSON.'));
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    parent::submitForm($form, $form_state);

    $token = trim((string) $form_state->getValue('api_token'));
    if ($token !== '') {
      $this->state->set('ai_content_translator.api_token', $token);
    }

    $this->config('ai_content_translator.settings')
      ->set('api_endpoint', $form_state->getValue('api_endpoint'))
      ->set('api_model', $form_state->getValue('api_model'))
      ->set('reasoning_effort', $form_state->getValue('reasoning_effort'))
      ->set('verbosity', $form_state->getValue('verbosity'))
      ->set('temperature', $form_state->getValue('temperature'))
      ->set('prompt_template', $form_state->getValue('prompt_template'))
      ->set('glossary', $form_state->getValue('glossary'))
      ->save();
  }

}
