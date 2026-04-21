<?php

namespace Drupal\lead_gen\Service;

use Drupal\Component\Serialization\Json;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\ImmutableConfig;
use Drupal\Core\Logger\LoggerChannel;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\key\KeyRepositoryInterface;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\ServerException;

/**
 * Provides Api helper functions for various lead gen services.
 */
class ServicesApi {

  /**
   * Reportin API config.
   *
   * @var \Drupal\Core\Config\ImmutableConfig
   */
  protected ImmutableConfig $config;

  /**
   * The key repository service.
   *
   * @var \Drupal\key\KeyRepositoryInterface
   */
  protected KeyRepositoryInterface $keyRepository;

  /**
   * HTTP client.
   *
   * @var \GuzzleHttp\ClientInterface
   */
  protected ClientInterface $httpClient;

  /**
   * Logger channel.
   *
   * @var \Drupal\Core\Logger\LoggerChannel
   */
  protected LoggerChannel $logger;

  /**
   * Services config.
   *
   * @var array
   */
  protected array $servicesConfig = [];

  /**
   * Constructs PrestoApi object.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   Config factory.
   * @param \Drupal\key\KeyRepositoryInterface $key_repository
   *   The key repository service.
   * @param \GuzzleHttp\ClientInterface $http_client
   *   HTTP client.
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $logger_factory
   *   Logger factory.
   */
  public function __construct(ConfigFactoryInterface $config_factory, KeyRepositoryInterface $key_repository, ClientInterface $http_client, LoggerChannelFactoryInterface $logger_factory) {
    $this->config = $config_factory->get('lead_gen.settings');
    $this->servicesConfig = $this->config->get('services') ?? [];
    $this->keyRepository = $key_repository;
    $this->httpClient = $http_client;
    $this->logger = $logger_factory->get('lead_gen_api');
  }

  /**
   * Get Similar Website lead data.
   *
   * @param string $domain
   *   Domain.
   * @param string $start_date
   *   Start date (Y-m-d).
   * @param string $end_date
   *   End date (Y-m-d).
   *
   * @return array|null
   *   API response.
   */
  public function getSimilarWebLead(string $domain, string $start_date, string $end_date): ?array {
    $response_text = NULL;
    $request = NULL;
    $api_key = NULL;
    $api_url = $this->servicesConfig['similar_web']['api_base_url'] ?? '';
    if ($api_key_key = $this->servicesConfig['similar_web']['api_key'] ?? NULL) {
      $key = $this->keyRepository->getKey($api_key_key);
      $api_key = $key ? $key->getKeyValue() : NULL;
    }

    if ($api_key) {
      try {
        $api_url = $api_url . '/website/' . $domain . '/lead-enrichment/all';
        $query = http_build_query([
          'api_key' => $api_key,
          'start_date' => $start_date,
          'end_date' => $end_date,
          'country' => 'world',
          'main_domain_only' => 'true',
          'format' => 'json',
          'show_verified' => 'false',
        ]);
        $response = $this->httpClient->get($api_url . '?' . $query, [
          'headers' => [
            'accept' => 'application/json',
          ],
        ]);

        if ($response->getStatusCode() == 200 || $response->getStatusCode() == 201) {
          $response_text = $response->getBody()->getContents();
          if (!empty($response_text)) {
            $data = Json::decode($response_text);
            return [
              'success' => TRUE,
              'data' => $data,
            ];
          }
          return [
            'success' => TRUE,
          ];
        }
      }
      catch (\Exception $e) {
        $this->logger->error('Similar Web Lead API error: @error <br> <pre>@lead</pre>', [
          '@error' => $e->getMessage(),
          '@lead' => $domain,
        ]);
        if (stripos($e->getMessage(), '404') !== FALSE) {
          return [
            'success' => TRUE,
          ];
        }
      }
    }

    return NULL;
  }

  /**
   * Get emails from hunter.
   *
   * @param string $domain
   *   Domain.
   *
   * @return array|null
   *   API response.
   */
  public function getHunterEmails(string $domain): ?array {
    $response_text = NULL;
    $request = NULL;
    $api_key = NULL;
    $api_url = $this->servicesConfig['hunter']['api_base_url'] ?? '';
    if ($api_key_key = $this->servicesConfig['hunter']['api_key'] ?? NULL) {
      $key = $this->keyRepository->getKey($api_key_key);
      $api_key = $key ? $key->getKeyValue() : NULL;
    }

    if ($api_key) {
      try {
        $api_url = $api_url . '/domain-search';
        $query = http_build_query([
          'api_key' => $api_key,
          'domain' => $domain,
        ]);
        $response = $this->httpClient->get($api_url . '?' . $query);

        if ($response->getStatusCode() == 200 || $response->getStatusCode() == 201) {
          $response_text = $response->getBody()->getContents();
          if (!empty($response_text)) {
            $data = Json::decode($response_text);
            return [
              'success' => TRUE,
              'data' => $data,
            ];
          }
          return [
            'success' => TRUE,
          ];
        }
      }
      catch (ServerException $e) {
        $this->logger->error('Hunter Email API error: @error <br> <pre>@lead</pre>', [
          '@error' => $e->getMessage(),
          '@lead' => $domain,
        ]);
      }
      catch (ClientException $e) {
        $this->logger->error('Hunter Email API error: @error <br> <pre>@lead</pre>', [
          '@error' => $e->getMessage(),
          '@lead' => $domain,
        ]);
      }
      catch (\Exception $e) {
        $this->logger->error('Hunter Email API error: @error <br> <pre>@lead</pre>', [
          '@error' => $e->getMessage(),
          '@lead' => $domain,
        ]);
      }
    }

    return NULL;
  }

  /**
   * Search organization in Apollo.
   *
   * @param string $search_str
   *   Search string.
   *
   * @return array|null
   *   Organization ID.
   */
  public function searchOrganizationApollo(string $search_str): ?array {
    $response_text = NULL;
    $request = NULL;
    $api_key = NULL;
    $api_url = $this->servicesConfig['apollo']['api_base_url'] ?? '';
    if ($api_key_key = $this->servicesConfig['apollo']['api_key'] ?? NULL) {
      $key = $this->keyRepository->getKey($api_key_key);
      $api_key = $key ? $key->getKeyValue() : NULL;
    }

    if ($api_key) {
      try {
        $api_url = $api_url . '/mixed_companies/search';

        $response = $this->httpClient->post($api_url, [
          'json' => [
            'q_organization_name' => $search_str,
            'organization_locations' => ['United Kingdom'],
          ],
          'headers' => [
            'Cache-Control' => 'no-cache',
            'Content-Type' => 'application/json',
            'accept' => 'application/json',
            'x-api-key' => $api_key,
          ],
        ]);

        if ($response->getStatusCode() == 200 || $response->getStatusCode() == 201) {
          $response_text = $response->getBody()->getContents();
          if (!empty($response_text)) {
            $data = Json::decode($response_text);
            if (!empty($data['organizations'][0])) {
              return [
                'success' => TRUE,
                'organization_id' => $data['organizations'][0]['id'],
              ];
            }
            if (!empty($data['accounts'][0])) {
              return [
                'success' => TRUE,
                'organization_id' => $data['accounts'][0]['organization_id'],
              ];
            }
          }
          return [
            'success' => TRUE,
          ];
        }
      }
      catch (\Exception $e) {
        $this->logger->error('Apollo API error: @error <br> <pre>@lead</pre>', [
          '@error' => $e->getMessage(),
          '@lead' => $search_str,
        ]);
        if (stripos($e->getMessage(), '422') != FALSE) {
          return [
            'success' => TRUE,
          ];
        }
      }
    }

    return NULL;
  }

  /**
   * Search organization in Apollo.
   *
   * @param string|null $organization_id
   *   Organization ID.
   * @param string|null $search_str
   *   Search string.
   * @param string|null $domain
   *   Domain.
   *
   * @return array|null
   *   API response.
   */
  public function searchPeopleApollo(?string $organization_id = NULL, ?string $search_str = NULL, ?string $domain = NULL): ?array {
    $response_text = NULL;
    $request = NULL;
    $api_key = NULL;
    $api_url = $this->servicesConfig['apollo']['api_base_url'] ?? '';
    if ($api_key_key = $this->servicesConfig['apollo']['api_key'] ?? NULL) {
      $key = $this->keyRepository->getKey($api_key_key);
      $api_key = $key ? $key->getKeyValue() : NULL;
    }

    if ($api_key) {
      try {
        $api_url = $api_url . '/mixed_people/search';

        if ($search_str) {
          $params = [
            'q_keywords' => $search_str,
          ];
        }
        if ($organization_id) {
          $params['organization_ids'] = [$organization_id];
        }

        if ($domain) {
          $params['q_organization_domains_list'] = [$domain];
        }
        if (!$params) {
          return NULL;
        }
        $response = $this->httpClient->post($api_url, [
          'json' => $params,
          'headers' => [
            'Cache-Control' => 'no-cache',
            'Content-Type' => 'application/json',
            'accept' => 'application/json',
            'x-api-key' => $api_key,
          ],
        ]);

        if ($response->getStatusCode() == 200 || $response->getStatusCode() == 201) {
          $response_text = $response->getBody()->getContents();

          if (!empty($response_text)) {
            $data = Json::decode($response_text);
            $new_contacts = [];
            foreach ($data['contacts'] as $contact) {
              if (!empty($contact['email'])) {
                $new_contacts[] = $contact;
              }
            }
            return [
              'success' => TRUE,
              'contacts' => $new_contacts,
            ];
          }
          return [
            'success' => TRUE,
          ];
        }
      }
      catch (ServerException $e) {
        $this->logger->error('Apollo API error: @error <br> <pre>@org</pre>', [
          '@error' => $e->getMessage(),
          '@org' => $organization_id,
        ]);
      }
      catch (ClientException $e) {
        $this->logger->error('Apollo API error: @error <br> <pre>@lead</pre>', [
          '@error' => $e->getMessage(),
          '@org' => $organization_id,
        ]);
      }
      catch (\Exception $e) {
        $this->logger->error('Apollo API error: @error <br> <pre>@org</pre>', [
          '@error' => $e->getMessage(),
          '@org' => $organization_id,
        ]);
      }
    }

    return NULL;
  }

  /**
   * Enrich people in Apollo.
   *
   * @param string|null $person_id
   *   Person ID.
   *
   * @return array|null
   *   API response.
   */
  public function enrichPeopleApollo(?string $person_id = NULL): ?array {
    $response_text = NULL;
    $request = NULL;
    $api_key = NULL;
    $api_url = $this->servicesConfig['apollo']['api_base_url'] ?? '';
    if ($api_key_key = $this->servicesConfig['apollo']['api_key'] ?? NULL) {
      $key = $this->keyRepository->getKey($api_key_key);
      $api_key = $key ? $key->getKeyValue() : NULL;
    }

    if ($api_key) {
      try {
        $api_url = $api_url . '/people/match';

        $response = $this->httpClient->post($api_url, [
          'json' => [
            'id' => $person_id,
          ],
          'headers' => [
            'Cache-Control' => 'no-cache',
            'Content-Type' => 'application/json',
            'accept' => 'application/json',
            'x-api-key' => $api_key,
          ],
        ]);

        if ($response->getStatusCode() == 200 || $response->getStatusCode() == 201) {
          $response_text = $response->getBody()->getContents();
          if (!empty($response_text)) {
            $data = Json::decode($response_text);
            \Drupal::messenger()->addMessage('<pre>' . print_r($data, 1) . '</pre>');
            return $data;
          }
        }
      }
      catch (ServerException $e) {
        $this->logger->error('Apollo API error: @error <br> <pre>@org</pre>', [
          '@error' => $e->getMessage(),
          '@org' => $person_id,
        ]);
      }
      catch (ClientException $e) {
        $this->logger->error('Apollo API error: @error <br> <pre>@lead</pre>', [
          '@error' => $e->getMessage(),
          '@org' => $person_id,
        ]);
      }
      catch (\Exception $e) {
        $this->logger->error('Apollo API error: @error <br> <pre>@org</pre>', [
          '@error' => $e->getMessage(),
          '@org' => $person_id,
        ]);
      }
    }

    return NULL;
  }

}
