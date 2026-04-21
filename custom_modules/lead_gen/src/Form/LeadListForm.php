<?php

namespace Drupal\lead_gen\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\lead_gen\Service\EntityHelper;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Lead list form.
 */
class LeadListForm extends FormBase {

  /**
   * Entity Helper.
   *
   * @var \Drupal\lead_gen\Service\EntityHelper
   */
  protected EntityHelper $entityHelper;

  /**
   * Constructs a BookingListForm object.
   *
   * @param \Drupal\lead_gen\Service\EntityHelper $entity_helper
   *   The entity helper service.
   */
  public function __construct(EntityHelper $entity_helper) {
    $this->entityHelper = $entity_helper;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('lead_gen.entity_helper'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'lead_gen_lead_list_form';
  }

  /**
   * Get title.
   */
  public function getTitle($lead_source = NULL) {
    return $this->t('@lead_source leads', [
      '@lead_source' => $lead_source->getName(),
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $lead_source = NULL): array {
    $form_state->set('lead_source', $lead_source);

    $leads = $this->getLeads($form_state);

    $form_state->set('leads', $leads);

    $form += $this->getFormFilters($form);

    $form['actions'] = [
      '#type' => 'actions',
      '#weight' => 1,
    ];

    $form['actions']['export'] = [
      '#type' => 'submit',
      '#value' => $this->t('Export as CSV'),
      '#submit' => [[$this, 'exportAsCsv']],
    ];

    $form['leads'] = [
      '#type' => 'table',
      '#header' => [
        $this->t('Name'),
        $this->t('Website'),
        $this->t('Monthly PV'),
        $this->t('Category'),
        $this->t('Tier'),
        $this->t('Countries'),
        $this->t('Devices'),
        $this->t('Contacts'),
      ],
      '#responsive' => TRUE,
      '#prefix' => '<div class="table-responsive">',
      '#suffix' => '</div>',
      '#attributes' => [
        'class' => [
          'lead-list-form-table',
        ],
      ],
      '#weight' => 2,
    ];

    $form['pager'] = [
      '#type' => 'pager',
      '#weight' => 10000,
    ];

    foreach ($leads as $lead_id => $lead) {
      $countries = isset($lead->field_countries) ? $lead->field_countries->view([
        'type' => 'lead_metric_formatter',
      ]) : '';

      $devices = isset($lead->field_devices) ? $lead->field_devices->view([
        'type' => 'lead_metric_formatter',
      ]) : '';

      $contacts = isset($lead->field_contacts) ? $lead->field_contacts->view([
        'type' => 'lead_contact_formatter',
      ]) : '';

      $form['leads'][$lead_id]['name'] = [
        '#type' => 'link',
        '#url' => Url::fromRoute('entity.lead.edit_form', [
          'lead' => $lead_id,
          'lead_source' => $lead_source->id(),
        ]),
        '#title' => $lead->getName(),
      ];

      $form['leads'][$lead_id]['website'] = [
        '#type' => 'html_tag',
        '#tag' => 'a',
        '#value' => $lead->field_website->value,
        '#attributes' => [
          'href' => 'https://' . $lead->field_website->value,
          'target' => '_blank',
        ],
      ];

      $form['leads'][$lead_id]['monthly_pv'] = [
        '#markup' => number_format($lead->field_monthly_pageviews->value ?? 0),
      ];

      $form['leads'][$lead_id]['category'] = [
        '#markup' => $lead->field_category->value,
      ];

      $form['leads'][$lead_id]['tier'] = [
        '#markup' => $lead->field_tier->value ? ucfirst(str_replace('_', ' ', $lead->field_tier->value)) : '',
      ];

      $form['leads'][$lead_id]['countries'] = $countries;

      $form['leads'][$lead_id]['devices'] = $devices;

      $contacts = $lead->field_contacts->getValue();
      if ($contacts) {
        $html_id = 'lead-gen-contacts-wrapper-' . $lead->id();
        $form['leads'][$lead_id]['contacts']['values'] = [
          '#type' => 'table',
          '#header' => [
            $this->t('Email'),
            $this->t('Status'),
            $this->t('Role'),
            $this->t('Disabled'),
          ],
          '#prefix' => '<div id="' . $html_id . '">',
          '#suffix' => '</div>',
        ];
        foreach ($contacts as $delta => $contact) {
          $form['leads'][$lead_id]['contacts']['values'][$delta]['email'] = [
            '#markup' => $contact['email'],
          ];
          $form['leads'][$lead_id]['contacts']['values'][$delta]['email_status'] = [
            '#markup' => $contact['email_status'],
          ];
          $form['leads'][$lead_id]['contacts']['values'][$delta]['role'] = [
            '#markup' => $contact['role'],
          ];
          $form['leads'][$lead_id]['contacts']['values'][$delta]['disabled'] = [
            '#type' => 'checkbox',
            '#title' => $this->t('Disabled'),
            '#title_display' => 'invisible',
            '#default_value' => $contact['disabled'] ?? 0,
          ];
        }
        $form['leads'][$lead_id]['contacts']['update'] = [
          '#type' => 'submit',
          '#value' => $this->t('Update Contacts'),
          '#lead_id' => $lead->id(),
          '#name' => 'update_contacts_' . $lead_id,
          '#submit' => [[$this, 'updateContacts']],
          '#ajax' => [
            'wrapper' => $html_id,
            'callback' => [$this, 'updateContactsAjax'],
          ],
        ];
      }

      $action_html_id = 'lead-gen-actions-wrapper-' . $lead->id();

      $form['leads'][$lead_id]['actions'] = [
        '#type' => 'actions',
        '#prefix' => '<div id="' . $action_html_id . '">',
        '#suffix' => '</div>',
      ];
    }

    $form['#attached']['library'][] = 'lead_gen/lead_list_form';
    return $form;
  }

  /**
   * Update contacts ajax handler.
   *
   * @param array $form
   *   Form array.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   Form State.
   */
  public function updateContactsAjax(array &$form, FormStateInterface $form_state): array {
    $triggering_element = $form_state->getTriggeringElement();
    $lead_id = $triggering_element['#lead_id'];
    return $form['leads'][$lead_id]['contacts']['values'];
  }

  /**
   * Update contacts.
   *
   * @param array $form
   *   Form array.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   Form State.
   */
  public function updateContacts(array &$form, FormStateInterface $form_state): void {
    $leads = $form_state->get('leads');
    $triggering_element = $form_state->getTriggeringElement();
    if ($lead_id = $triggering_element['#lead_id'] ?? NULL) {
      $lead = $leads[$lead_id];
      $values = $form_state->getValues();
      $lead_contact_values = $values['leads'][$lead->id()]['contacts']['values'] ?? [];

      $lead_contacts = $lead->field_contacts->getValue();
      foreach ($lead_contacts as $delta => &$lead_contact) {
        $lead_contact['disabled'] = $lead_contact_values[$delta]['disabled'] ?? 0;
      }

      $lead->field_contacts = $lead_contacts;
      $lead->save();
      $this->messenger()->addMessage($this->t('Contacts updated for <strong>@lead</strong> lead', [
        '@lead' => $lead->getName(),
      ]));
      $form_state->setRebuild();
    }
  }

  /**
   * Send to hubspot ajax handler.
   *
   * @param array $form
   *   Form array.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   Form State.
   */
  public function sendToHubSpotAjax(array &$form, FormStateInterface $form_state): array {
    $triggering_element = $form_state->getTriggeringElement();
    $lead_id = $triggering_element['#lead_id'];
    return $form['leads'][$lead_id]['actions'];
  }

  /**
   * Send to hubspot.
   *
   * @param array $form
   *   Form array.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   Form State.
   */
  public function sendToHubSpot(array &$form, FormStateInterface $form_state): void {
    $leads = $form_state->get('leads');
    $triggering_element = $form_state->getTriggeringElement();
    $lead_id = $triggering_element['#lead_id'];
    $lead = $leads[$lead_id];
    $lead->field_hubspot_contact_id->value = 1234;
    $lead->save();
    $this->messenger()->addMessage($this->t('Lead sent to HubSpot'));
    $form_state->setRebuild();
  }

  /**
   * Get form filters.
   *
   * @param array $form
   *   Form array.
   */
  public function getFormFilters(array $form) {
    $query = $this->getRequest()->query->all();
    $tier_options = $this->entityHelper->getFieldAllowedValues('field_tier', 'lead', 'lead');
    $countries = $this->entityHelper->getCountries();

    $country_options = [];
    foreach ($countries as $country) {
      $country_options[$country->getName()] = $country->getName();
    }

    $form['filters'] = [
      '#type' => 'details',
      '#title' => $this->t('Filters'),
      '#open' => TRUE,
      '#tree' => TRUE,
    ];

    $form['filters']['is_processed'] = [
      '#type' => 'select',
      '#title' => $this->t('Enriched'),
      '#options' => [
        0 => $this->t('No'),
        1 => $this->t('Yes'),
      ],
      '#empty_option' => $this->t('- Select -'),
      '#empty_value' => '',
      '#default_value' => $query['is_processed'] ?? '',
    ];

    $form['filters']['tier'] = [
      '#type' => 'select',
      '#title' => $this->t('Tier'),
      '#options' => $tier_options,
      '#empty_option' => $this->t('- Select -'),
      '#empty_value' => '',
      '#default_value' => $query['tier'] ?? '',
    ];

    $form['filters']['country'] = [
      '#type' => 'details',
      '#title' => $this->t('Country'),
      '#attributes' => [
        'class' => ['country-filter-wrapper'],
      ],
    ];

    $form['filters']['country']['country'] = [
      '#type' => 'select',
      '#title' => $this->t('Country'),
      '#options' => ['ROW' => $this->t('ROW')] + $country_options,
      '#empty_option' => $this->t('- Select -'),
      '#empty_value' => '',
      '#default_value' => $query['country']['country'] ?? '',
    ];

    $form['filters']['country']['op'] = [
      '#type' => 'select',
      '#title' => $this->t('Operator'),
      '#options' => [
        '>' => '>',
        '<' => '<',
        '>=' => '>=',
        '<=' => '<=',
      ],
      '#empty_option' => $this->t('- Select -'),
      '#empty_value' => '',
      '#default_value' => '>=',
      '#default_value' => $query['country']['op'] ?? '',
    ];

    $form['filters']['country']['value'] = [
      '#type' => 'number',
      '#title' => $this->t('Value'),
      '#default_value' => $query['country']['value'] ?? '',
    ];

    $form['filters']['device'] = [
      '#type' => 'details',
      '#title' => $this->t('Device'),
      '#attributes' => [
        'class' => ['device-filter-wrapper'],
      ],
    ];

    $form['filters']['device']['device'] = [
      '#type' => 'select',
      '#title' => $this->t('Device'),
      '#options' => [
        'mobile' => $this->t('Mobile'),
        'desktop' => $this->t('Desktop'),
      ],
      '#empty_option' => $this->t('- Select -'),
      '#empty_value' => '',
      '#default_value' => $query['device']['device'] ?? '',
    ];

    $form['filters']['device']['op'] = [
      '#type' => 'select',
      '#title' => $this->t('Operator'),
      '#options' => [
        '>' => '>',
        '<' => '<',
        '>=' => '>=',
        '<=' => '<=',
      ],
      '#empty_option' => $this->t('- Select -'),
      '#empty_value' => '',
      '#default_value' => '>=',
      '#default_value' => $query['device']['op'] ?? '',
    ];

    $form['filters']['device']['value'] = [
      '#type' => 'number',
      '#title' => $this->t('Value'),
      '#default_value' => $query['device']['value'] ?? '',
    ];

    $form['filters']['actions'] = [
      '#type' => 'actions',
    ];

    $form['filters']['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Apply filters'),
      '#submit' => [[$this, 'applyFilterSubmit']],
    ];

    $form['filters']['actions']['reset'] = [
      '#type' => 'link',
      '#title' => $this->t('Reset'),
      '#url' => Url::fromRoute('<current>'),
      '#attributes' => [
        'class' => ['button'],
      ],
    ];

    return $form;
  }

  /**
   * Apply filter submit.
   *
   * @param array $form
   *   Form array.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   Form state.
   */
  public function applyFilterSubmit(array $form, FormStateInterface $form_state) {
    $values = $form_state->getValue('filters');

    $query = [];

    if (isset($values['is_processed'])) {
      $query['is_processed'] = $values['is_processed'];
    }

    if (!empty($values['tier'])) {
      $query['tier'] = $values['tier'];
    }

    foreach (['country', 'device'] as $type) {
      if (!empty($values[$type][$type]) && !empty($values[$type]['op']) && !empty($values[$type]['value'])) {
        $query[$type] = $values[$type];
      }
    }

    if ($query) {
      $form_state->setRedirect('<current>', [], [
        'query' => $query,
      ]);
    }
    else {
      $this->messenger()->addWarning($this->t('Please select at least one filter'));
    }
  }

  /**
   * Get leads.
   *
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   Form state interface.
   * @param bool $all
   *   All or paginated.
   * @param bool|null $is_processed
   *   Is processed.
   *
   * @return \Drupal\lead_gen\LeadInterface[]
   *   Leads array.
   */
  private function getLeads(FormStateInterface $form_state, bool $all = FALSE, ?bool $is_processed = NULL) {
    $query_values = $this->getRequest()->query->all();
    $lead_source = $form_state->get('lead_source');
    $params = [
      'order_by' => 'id',
      'order_dir' => 'ASC',
      'lead_source' => $lead_source->id(),
    ];

    if (!$all) {
      $params['pager'] = 50;
    }

    if (isset($is_processed)) {
      $params['is_processed'] = $is_processed;
    }

    return $this->entityHelper->getLeads($params + $query_values);
  }

  /**
   * Export as CSV submit handler.
   *
   * @param array $form
   *   Form array.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   Form state.
   */
  public function exportAsCsv(array $form, FormStateInterface $form_state) {
    $leads = $this->getLeads($form_state, TRUE, TRUE);
    $lead_source = $form_state->get('lead_source');

    $csv_rows[] = [
      'Company Name',
      'Company Domain',
      'Monthly Pageviews',
      'Top Country',
      'Mobile',
      'Desktop',
      'Industry',
      'Email',
      'First Name',
      'Role/Title',
    ];
    foreach ($leads as $lead) {
      $countries = $lead->field_countries->getValue();
      $top_country = $countries[0]['metric'] ?? [];

      $devices = $lead->field_devices->getValue();
      $mobile = $desktop = '';
      foreach ($devices as $device) {
        if ($device['metric'] == 'mobile') {
          $mobile = $device['value'] . '%';
        }
        else {
          $desktop = $device['value'] . '%';
        }
      }

      foreach ($lead->field_contacts->getValue() as $contact) {
        if ($contact['disabled'] != 1) {
          $csv_rows[] = [
            $lead->getName(),
            $lead->field_website->value,
            $lead->field_monthly_pageviews->value,
            $top_country,
            $mobile,
            $desktop,
            $lead->field_category->value,
            $contact['email'] ?? '',
            $contact['first_name'] ?? '',
            $contact['role'] ?? '',
          ];
        }
      }
    }

    $csv = $this->entityHelper->generateCsv($csv_rows, strtolower(str_replace(' ', '-', $lead_source->getName())));
    if (isset($csv['file'])) {
      $csv_url = $csv['file']->createFileUrl(FALSE);
      $form_state->setRedirectUrl(Url::fromUri($csv_url));
    }
    else {
      $this->messenger()->addError($this->t('CSV export failed'));
    }
  }

}
