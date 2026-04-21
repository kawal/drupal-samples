<?php

namespace Drupal\acme_nfl;

use Drupal\Core\Config\ConfigFactory;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Logger\LoggerChannelFactory;
use Drupal\Core\Config\ImmutableConfig;

/**
 * NFL team service class.
 */
class NflTeamService {

  /**
   * Endpoint for retrieving team list.
   */
  const TEAM_ENDPOINT = 'team_list/NFL.JSON';

  /**
   * Team division vocabulary ID.
   */
  const TEAM_DIVISION_VID = 'nfl_team_division';

  /**
   * Team conference vocabulary ID.
   */
  const TEAM_CONFERENCE_VID = 'nfl_team_conference';

  /**
   * Guzzle Http Client.
   *
   * @var \GuzzleHttp\Client
   */
  protected Client $httpClient;

  /**
   * Configuration Factory.
   *
   * @var \Drupal\Core\Config\ConfigFactory
   */
  protected ConfigFactory $configFactory;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected EntityTypeManagerInterface $entityTypeManager;

  /**
   * NFL module config.
   *
   * @var \Drupal\Core\Config\ImmutableConfig
   */
  protected ImmutableConfig $config;

  /**
   * Logger factory.
   *
   * @var \Drupal\Core\Logger\LoggerChannelFactory
   */
  protected LoggerChannelFactory $loggerFactory;

  /**
   * Class contructor.
   */
  public function __construct(Client $http_client, ConfigFactory $config_factory, EntityTypeManagerInterface $entity_type_manager, LoggerChannelFactory $logger_factory) {
    $this->httpClient = $http_client;
    $this->configFactory = $config_factory;
    $this->entityTypeManager = $entity_type_manager;
    $this->config = $config_factory->get('acme_nfl.acme_nfl_config');
    $this->loggerFactory = $logger_factory->get('acme_nfl');
  }

  /**
   * Synchronizes remote teams with Drupal entity.
   */
  public function syncTeams() {
    $nfl_team_storage = $this->entityTypeManager->getStorage('nfl_team');
    $editable_config = $this->configFactory->getEditable('acme_nfl.acme_nfl_config');

    $response = $this->fetchTeams();
    // Only process data if remote hash has changed.
    if ($this->hasRemoteDataChanged($response['hash']) && !empty($response['results']['data'])) {
      $teams = $response['results']['data']['team'];

      foreach ($teams as $team) {
        // Only proceed if team doesn't exist in Drupal.
        if (!$this->checkTeamExists($team['id'])) {
          $division_tid = $this->getDivisionByName($team['division']);
          $conference_tid = $this->getConferenceByName($team['conference']);

          $fields = [
            'name' => $team['name'],
            'nickname' => $team['nickname'],
            'display_name' => $team['display_name'],
            'team_id' => $team['id'],
            'field_division' => $division_tid,
            'field_conference' => $conference_tid,
          ];

          // Create NFL Team entity.
          $nfl_team_storage->create($fields)->save();
        }
      }
      // Set the hash from API response.
      $editable_config->set('last_update_hash', $response['hash'])->save();
    }
  }

  /**
   * Makes API call to fetch team list from remote API.
   *
   * @return array
   *   Array of teams.
   */
  public function fetchTeams() {
    $url = $this->config->get('api_base_url') . self::TEAM_ENDPOINT;

    try {
      $request = $this->httpClient->request('GET', $url, [
        'query' => [
          'api_key' => $this->config->get('api_key'),
        ],
      ]);

      $data = json_decode($request->getBody(), TRUE);
      return $data;
    }
    catch (RequestException $e) {
      $this->loggerFactory->error('API Error: @message', [
        '@message' => $e->getMessage(),
      ]);
    }
  }

  /**
   * Checks if remote data has changed based on hash.
   *
   * @param string $remote_hash
   *   Remote hash.
   *
   * @return bool
   *   Data changed or not.
   */
  private function hasRemoteDataChanged($remote_hash) {
    if ($this->config->get('last_update_hash') != $remote_hash) {
      return TRUE;
    }
    return FALSE;
  }

  /**
   * Retreives NFL Division taxonomy tid.
   *
   * @param string $division_name
   *   Division name.
   *
   * @return int
   *   Term Id.
   */
  private function getDivisionByName($division_name) {
    $term_storage = $this->entityTypeManager->getStorage('taxonomy_term');

    $fields = [
      'name' => $division_name,
      'vid' => self::TEAM_DIVISION_VID,
    ];

    $terms = $term_storage->loadByProperties($fields);

    // If exists then return tid else create taxonomy term.
    if (!empty($terms)) {
      $term = array_pop($terms);
      return $term->id();
    }
    else {
      $tid = $term_storage->create($fields)->save();
      return $tid;
    }
  }

  /**
   * Retreives NFL Conference taxonomy tid.
   *
   * @param string $conference_name
   *   Conference name.
   *
   * @return int
   *   Term Id.
   */
  private function getConferenceByName($conference_name) {
    $term_storage = $this->entityTypeManager->getStorage('taxonomy_term');

    $fields = [
      'name' => $conference_name,
      'vid' => self::TEAM_CONFERENCE_VID,
    ];

    $terms = $term_storage->loadByProperties($fields);

    // If exists then return tid else create taxonomy term.
    if (!empty($terms)) {
      $term = array_pop($terms);
      return $term->id();
    }
    else {
      $tid = $term_storage->create($fields)->save();
      return $tid;
    }
  }

  /**
   * Checks if team already exists.
   *
   * @param int $ext_team_id
   *   Ext team ID.
   *
   * @return bool
   *   Team exists or not.
   */
  private function checkTeamExists($ext_team_id) {
    $nfl_team_storage = $this->entityTypeManager->getStorage('nfl_team');
    $teams = $nfl_team_storage->loadByProperties(['team_id' => $ext_team_id]);
    return !empty($teams) ? TRUE : FALSE;
  }

}
