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
    $form['api'] = [
      '#type' => 'details',
      '#title' => $this->t('API connection'),
      '#open' => TRUE,
    ];
    $form['api']['api_endpoint'] = [
      '#type' => 'url',
      '#title' => $this->t('API endpoint'),
      '#description' => $this->t('An OpenAI-compatible chat completions endpoint. Works with OpenAI, Azure OpenAI and local servers (e.g. Ollama, LM Studio, vLLM).'),
      '#config_target' => 'ai_content_translator.settings:api_endpoint',
      '#required' => TRUE,
    ];
    // The API token lives in State (not config), so it is handled manually.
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
      '#config_target' => 'ai_content_translator.settings:api_model',
      '#required' => TRUE,
    ];
    $form['api']['request_timeout'] = [
      '#type' => 'number',
      '#title' => $this->t('Request timeout (seconds)'),
      '#description' => $this->t('How long to wait for the API to respond. Increase for large content or slow/reasoning models.'),
      '#min' => 1,
      '#config_target' => 'ai_content_translator.settings:request_timeout',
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
      '#config_target' => 'ai_content_translator.settings:reasoning_effort',
    ];
    $form['params']['verbosity'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Verbosity'),
      '#description' => $this->t('e.g. low, medium, high. Sent only when set.'),
      '#config_target' => 'ai_content_translator.settings:verbosity',
    ];
    $form['params']['temperature'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Temperature'),
      '#description' => $this->t('A number, e.g. 0.2. Sent only when set.'),
      '#config_target' => 'ai_content_translator.settings:temperature',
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
      '#config_target' => 'ai_content_translator.settings:prompt_template',
      '#required' => TRUE,
    ];
    $form['prompt']['glossary'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Preferred translations (glossary)'),
      '#description' => $this->t('Optional JSON keyed by langcode, e.g. {"ar": {"Term": "الترجمة"}}. Applied on top of the prompt. Leave empty to disable.'),
      '#rows' => 6,
      '#config_target' => 'ai_content_translator.settings:glossary',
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
    // Config values are saved by the parent through #config_target; only the
    // API token needs handling here, because it is kept in State.
    parent::submitForm($form, $form_state);

    $token = trim((string) $form_state->getValue('api_token'));
    if ($token !== '') {
      $this->state->set('ai_content_translator.api_token', $token);
    }
  }

}
