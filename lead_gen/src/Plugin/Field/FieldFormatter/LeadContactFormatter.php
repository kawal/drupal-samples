<?php

namespace Drupal\lead_gen\Plugin\Field\FieldFormatter;

use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\FormatterBase;

/**
 * Plugin implementation of the 'lead_contact_formatter' formatter.
 *
 * @FieldFormatter(
 *   id = "lead_contact_formatter",
 *   label = @Translation("Default"),
 *   field_types = {"lead_contact"}
 * )
 */
class LeadContactFormatter extends FormatterBase {

  /**
   * {@inheritdoc}
   */
  public function viewElements(FieldItemListInterface $items, $langcode) {
    $rows = [];
    foreach ($items as $delta => $item) {
      $rows[] = [
        $item->email,
        $item->email_status,
        $item->first_name,
        $item->last_name,
        $item->disabled ? $this->t('Yes') : $this->t('No'),
      ];
    }

    $element = [];
    if ($rows) {
      $element = [
        '#type' => 'table',
        '#header' => [
          $this->t('Email'),
          $this->t('Email Status'),
          $this->t('First Name'),
          $this->t('Last Name'),
          $this->t('Disabled'),
        ],
        '#rows' => $rows,
        '#prefix' => '<div class="table-responsive">',
        '#suffix' => '</div>',
      ];
    }

    return $element;
  }

}
