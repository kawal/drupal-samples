<?php

namespace Drupal\lead_gen\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\key\KeyRepositoryInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Configuration form for the Lead Generation settings.
 */
class LeadGenSettingsForm extends ConfigFormBase {

  /**
   * The key repository service.
   *
   * @var \Drupal\key\KeyRepositoryInterface
   */
  protected KeyRepositoryInterface $keyRepository;

  /**
   * Constructs an LeadGenSettingsForm object.
   *
   * @param \Drupal\key\KeyRepositoryInterface $key_repository
   *   The key repository service.
   */
  public function __construct(KeyRepositoryInterface $key_repository) {
    $this->keyRepository = $key_repository;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('key.repository')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'lead_gen_lead_gen_settings_form';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return [
      'lead_gen.settings',
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->config('lead_gen.settings');
    $keys = $this->keyRepository->getKeys();
    foreach ($keys as $key) {
      $key_options[$key->id()] = $key->label();
    }

    $service_config = $config->get('services');

    $form['services'] = [
      '#type' => 'details',
      '#title' => $this->t('Services'),
      '#open' => TRUE,
      '#tree' => TRUE,
    ];

    $form['services']['similar_web'] = [
      '#type' => 'details',
      '#title' => $this->t('Similar Web'),
    ];

    $form['services']['similar_web']['api_base_url'] = [
      '#type' => 'textfield',
      '#title' => $this->t('API URL'),
      '#default_value' => $service_config['similar_web']['api_base_url'] ?? '',
    ];

    $form['services']['similar_web']['api_key'] = [
      '#type' => 'select',
      '#title' => $this->t('API Key'),
      '#options' => $key_options,
      '#empty_option' => $this->t('- Select -'),
      '#empty_value' => '',
      '#default_value' => $service_config['similar_web']['api_key'] ?? '',
    ];

    $form['services']['hunter'] = [
      '#type' => 'details',
      '#title' => $this->t('Hunter.io'),
    ];

    $form['services']['hunter']['api_base_url'] = [
      '#type' => 'textfield',
      '#title' => $this->t('API URL'),
      '#default_value' => $service_config['hunter']['api_base_url'] ?? '',
    ];

    $form['services']['hunter']['api_key'] = [
      '#type' => 'select',
      '#title' => $this->t('API Key'),
      '#options' => $key_options,
      '#empty_option' => $this->t('- Select -'),
      '#empty_value' => '',
      '#default_value' => $service_config['hunter']['api_key'] ?? '',
    ];

    $form['services']['apollo'] = [
      '#type' => 'details',
      '#title' => $this->t('Apollo.io'),
    ];

    $form['services']['apollo']['api_base_url'] = [
      '#type' => 'textfield',
      '#title' => $this->t('API URL'),
      '#default_value' => $service_config['apollo']['api_base_url'] ?? '',
    ];

    $form['services']['apollo']['api_key'] = [
      '#type' => 'select',
      '#title' => $this->t('API Key'),
      '#options' => $key_options,
      '#empty_option' => $this->t('- Select -'),
      '#empty_value' => '',
      '#default_value' => $service_config['apollo']['api_key'] ?? '',
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->config('lead_gen.settings')
      ->set('services', $form_state->getValue('services'))
      ->save();
    $this->messenger()->addStatus($this->t('The configuration has been updated.'));
  }

}
