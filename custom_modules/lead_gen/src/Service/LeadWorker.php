<?php

namespace Drupal\lead_gen\Service;

use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Logger\LoggerChannelInterface;
use Drupal\lead_gen\Service\EntityHelper as LeadGenEntityHelper;
use Drupal\lead_gen\LeadInterface;

/**
 * Lead worker service.
 */
class LeadWorker {

  /**
   * Logging channel.
   *
   * @var \Drupal\Core\Logger\LoggerChannelInterface
   */
  protected LoggerChannelInterface $logger;

  /**
   * Entity helper.
   *
   * @var \Drupal\lead_gen\Service\EntityHelper
   */
  protected LeadGenEntityHelper $leadGenEntityHelper;

  /**
   * Services API.
   *
   * @var \Drupal\lead_gen\Service\ServicesApi
   */
  protected ServicesApi $servicesApi;

  /**
   * Country names by id.
   *
   * @var array
   */
  protected array $countryNamesById = [];

  /**
   * Constructs a LeadWorker object.
   *
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $logger_factory
   *   Logger.
   * @param \Drupal\lead_gen\Service\EntityHelper $lead_gen_entity_helper
   *   Lead Gen Entity helper.
   * @param \Drupal\lead_gen\Service\ServicesApi $services_api
   *   Services API.
   */
  public function __construct(
    LoggerChannelFactoryInterface $logger_factory,
    LeadGenEntityHelper $lead_gen_entity_helper,
    ServicesApi $services_api,
  ) {
    $this->logger = $logger_factory->get('lead_gen');
    $this->leadGenEntityHelper = $lead_gen_entity_helper;
    $this->servicesApi = $services_api;
    $countries = $lead_gen_entity_helper->getCountries();

    foreach ($countries as $country) {
      $this->countryNamesById[$country->field_country_id->value] = $country->getName();
    }

  }

  /**
   * Process leads.
   */
  public function processLeads() {
    $leads = $this->leadGenEntityHelper->getLeads([
      'is_processed' => 0,
      'has_domain' => TRUE,
      'order_by' => 'id',
      'order_dir' => 'ASC',
      'limit' => 30,
    ]);

    foreach ($leads as $lead) {
      $this->processLead($lead);
    }
  }

  /**
   * Process lead.
   *
   * @param \Drupal\lead_gen\LeadInterface $lead
   *   Lead entity.
   */
  public function processLead(LeadInterface $lead) {
    $start_date = date('Y-m', strtotime('-13 months'));
    $end_date = date('Y-m', strtotime('-2 months'));

    $lead->field_website->value = str_replace('www.', '', $lead->field_website->value);
    if (!$lead->field_similarweb_enriched->value) {
      $response = $this->servicesApi->getSimilarWebLead($lead->field_website->value, $start_date, $end_date);

      if (!empty($response['success'])) {
        $lead->field_similarweb_enriched->value = 1;
      }

      if ($data = $response['data'] ?? []) {
        $mobile_desktop_share = array_reverse($data['mobile_desktop_share']);
        $visits_row_count = count($data['visits'] ?? []);

        $aggregated_metrics = [
          'company_name' => $data['company_name'] ?? NULL,
          'headquarters' => $data['headquarters'] ?? NULL,
          'website_category' => $data['website_category_new'] ?? NULL,
          'total_visits' => $data['visits'] ? array_sum(array_column($data['visits'], 'value')) : 0,
          'total_unique_visitors' => array_sum(array_column($data['unique_visitors'], 'value')),
          'average_pages_per_visit' => $data['pages_per_visit'] ? array_sum(array_column($data['pages_per_visit'], 'value')) / count($data['pages_per_visit']) : 0,
          'mobile_share' => ($mobile_desktop_share[0]['value']['mobile_share'] ?? 0) * 100,
          'desktop_share' => ($mobile_desktop_share[0]['value']['desktop_share'] ?? 0) * 100,
          'zip_code' => $data['zip_code'] ?? NULL,
        ];

        $aggregated_metrics['total_pageviews'] = $aggregated_metrics['total_visits'] * $aggregated_metrics['average_pages_per_visit'];

        $lead->name->value = $aggregated_metrics['company_name'] ?? $lead->name->value;
        $lead->field_headquarters->value = $aggregated_metrics['headquarters'];
        $lead->field_category->value = $aggregated_metrics['website_category'];
        $lead->field_total_visits->value = $aggregated_metrics['total_visits'];
        $lead->field_total_pageviews->value = $aggregated_metrics['total_visits'] * $aggregated_metrics['average_pages_per_visit'];
        $lead->field_monthly_pageviews->value = $visits_row_count ? ($aggregated_metrics['total_pageviews'] / $visits_row_count) : 0;

        if ($lead->field_monthly_pageviews->value < 220000) {
          $lead->field_tier->value = 'elevate';
        }
        else {
          $lead->field_tier->value = 'catapult_premier';
        }

        $lead->field_zip_code->value = $aggregated_metrics['zip_code'];
        $lead->field_devices = [
          [
            'metric' => 'mobile',
            'value' => round($aggregated_metrics['mobile_share']),
          ],
          [
            'metric' => 'desktop',
            'value' => round($aggregated_metrics['desktop_share']),
          ],
        ];

        $country_values = [];
        $country_data = $this->parseCountryData($data['geography_share'] ?? []);
        foreach ($country_data as $country_name => $value) {
          $country_values[] = [
            'metric' => $country_name,
            'value' => round($value),
          ];
        }

        $lead->field_countries = $country_values;
      }
    }

    if (!$lead->field_similarweb_enriched->value) {
      return;
    }
    $contacts = [];
    if (!empty($lead->field_contacts->email)) {
      $contacts = $lead->field_contacts->getValue();
    }

    if (!$lead->field_hunter_io_enriched->value) {
      $response = $this->servicesApi->getHunterEmails($lead->field_website->value);
      if (!empty($response['success'])) {
        $lead->field_hunter_io_enriched->value = 1;
      }
      if (isset($response['data']['data'])) {
        if (!empty($response['data']['data']['emails'])) {
          foreach ($response['data']['data']['emails'] as $email) {
            $contacts[] = [
              'first_name' => $email['first_name'] ?? NULL,
              'last_name' => $email['last_name'] ?? NULL,
              'role' => $email['position'] ?? NULL,
              'email' => $email['value'],
              'confidence_score' => $email['confidence'],
              'email_status' => $email['verification']['status'] ?? '',
            ];
          }
        }
      }
    }

    if (!$lead->field_apollo_io_enriched->value) {
      $apollo_status = FALSE;
      $response = $this->servicesApi->searchOrganizationApollo($lead->name->value);
      if (!empty($response['success'])) {
        $apollo_status = TRUE;
      }
      if (!empty($response['organization_id'])) {
        $apollo_contacts_response = $this->servicesApi->searchPeopleApollo($response['organization_id']);
        if (empty($apollo_contacts_response['success'])) {
          $apollo_status = FALSE;
        }
        if (!empty($apollo_contacts_response['contacts'])) {
          foreach ($apollo_contacts_response['contacts'] as $apollo_contact) {
            $contacts[] = [
              'first_name' => $apollo_contact['first_name'] ?? NULL,
              'last_name' => $apollo_contact['last_name'] ?? NULL,
              'email' => $apollo_contact['email'],
              'email_status' => $apollo_contact['email_status'],
              'role' => $apollo_contact['title'] ?? NULL,
            ];
          }
        }
      }

      $lead->field_apollo_io_enriched->value = (int) $apollo_status;
    }

    if ($lead->field_similarweb_enriched->value && $lead->field_hunter_io_enriched->value && $lead->field_apollo_io_enriched->value) {
      $lead->field_is_processed->value = 1;
    }
    if ($contacts) {
      $lead->field_contacts = $contacts;
    }
    $lead->save();
  }

  /**
   * Parse country data.
   *
   * @param array $geography_share
   *   Geography share.
   *
   * @return array
   *   Country share array.
   */
  protected function parseCountryData(array $geography_share): array {
    if (!$geography_share) {
      return [];
    }
    $country_totals = [];
    $entry_count = count($geography_share ?? []);

    foreach ($geography_share as $entry) {
      if (!isset($entry['value'])) {
        continue;
      }
      foreach ($entry['value'] as $country_data) {
        $country = $country_data['country'];
        $share = $country_data['share'];

        if (!isset($country_totals[$country])) {
          $country_totals[$country] = 0;
        }
        $country_totals[$country] += $share;
      }
    }

    // Convert total share to average share over all dates.
    foreach ($country_totals as $country => $total_share) {
      $country_totals[$country] = $total_share / $entry_count;
    }

    // Sort countries by average share in descending order.
    arsort($country_totals);

    // Extract top 4 countries.
    $top_4 = array_slice($country_totals, 0, 4, TRUE);
    $top_4_total = array_sum($top_4);

    // Calculate Rest of World average share.
    $rest_of_world_total = 1 - $top_4_total;

    // Format result.
    $result = [
      'top_4_countries' => $top_4,
      'rest_of_world' => $rest_of_world_total
    ];

    $geography_share_formatted = [];
    if (isset($result['top_4_countries'])) {
      foreach ($result['top_4_countries'] as $geo_id => $share) {
        $country_name = $this->countryNamesById[$geo_id] ?? $geo_id;
        $geography_share_formatted[$country_name] = $share * 100;
      }
    }

    if (isset($result['rest_of_world'])) {
      $geography_share_formatted['ROW'] = $result['rest_of_world'] * 100;
    }
    return $geography_share_formatted;

  }

}
