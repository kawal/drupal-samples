<?php

namespace Drupal\lead_gen\Plugin\SimpleCron;

use Drupal\simple_cron\Plugin\SimpleCronPluginBase;
use Drupal\lead_gen\Service\LeadWorker;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Process leads.
 *
 * @SimpleCron(
 *   id = "process_leads",
 *   label = @Translation("Process leads", context = "Lead Gen")
 * )
 */
class ProcessLeads extends SimpleCronPluginBase {

  /**
   * Lead worker service..
   *
   * @var \Drupal\lead_gen\Service\LeadWorker
   */
  protected LeadWorker $leadWorker;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    $instance = parent::create($container, $configuration, $plugin_id, $plugin_definition);
    $instance->leadWorker = $container->get('lead_gen.lead_worker');
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function process(): void {
    $this->leadWorker->processLeads();
  }

}
