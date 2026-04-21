<?php

namespace Drupal\acme_nfl\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Class AcmeNflConfigForm.
 */
class AcmeNflConfigForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return [
      'acme_nfl.acme_nfl_config',
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'acme_nfl_config_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config('acme_nfl.acme_nfl_config');

    $form['api_key'] = [
      '#type' => 'textfield',
      '#title' => $this->t('API Key'),
      '#required' => TRUE,
      '#default_value' => $config->get('api_key'),
    ];
 
    $form['api_base_url'] = [
      '#type' => 'url',
      '#title' => $this->t('API Base URL'),
      '#required' => TRUE,
      '#default_value' => $config->get('api_base_url'),
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    parent::submitForm($form, $form_state);

    $this->config('acme_nfl.acme_nfl_config')
      ->set('api_key', $form_state->getValue('api_key'))
      ->set('api_base_url', $form_state->getValue('api_base_url'))
      ->save();
  }

}
