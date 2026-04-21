<?php

namespace Drupal\lead_gen\Plugin\Field\FieldWidget;

use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\WidgetBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Defines the 'contact_widget' field widget.
 *
 * @FieldWidget(
 *   id = "lead_contact_widget",
 *   label = @Translation("Default"),
 *   field_types = {"lead_contact"},
 * )
 */
class LeadContactWidget extends WidgetBase {

  /**
   * {@inheritdoc}
   */
  public function formElement(FieldItemListInterface $items, $delta, array $element, array &$form, FormStateInterface $form_state) {
    $element['email'] = [
      '#type' => 'email',
      '#title' => $this->t('Email'),
      '#default_value' => $items[$delta]->email ?? '',
      '#prefix' => '<div class="lead-contact-row-wrapper">',
      '#size' => 30,
    ];

    $element['confidence_score'] = [
      '#type' => 'number',
      '#title' => $this->t('Confidence score'),
      '#default_value' => $items[$delta]->confidence_score ?? '',
    ];

    $element['email_status'] = [
      '#type' => 'select',
      '#title' => $this->t('Email status'),
      '#options' => [
        '' => $this->t('- Select -'),
        'accept_all' => $this->t('Accept All'),
        'valid' => $this->t('Valid'),
      ],
      '#default_value' => $items[$delta]->email_status ?? '',
    ];

    $element['role'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Role'),
      '#default_value' => $items[$delta]->role ?? '',
      '#size' => 10,
    ];

    $element['first_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('First Name'),
      '#default_value' => $items[$delta]->first_name ?? '',
      '#size' => 10,
    ];

    $element['last_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Last Name'),
      '#default_value' => $items[$delta]->last_name ?? '',
      '#size' => 10,
    ];

    $element['disabled'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Disabled'),
      '#default_value' => $items[$delta]->disabled ?? '',
      '#size' => 10,
      '#suffix' => '</div>',
    ];

    $element['#attached']['library'][] = 'lead_gen/lead_contact_default_widget';
    return $element;
  }

}
