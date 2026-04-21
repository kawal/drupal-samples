<?php

namespace Drupal\acme_nfl;

use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityListBuilder;
use Drupal\Core\Link;

/**
 * Defines a class to build a listing of NFL Team entities.
 *
 * @ingroup acme_nfl
 */
class NflTeamListBuilder extends EntityListBuilder {

  /**
   * {@inheritdoc}
   */
  public function buildHeader() {
    $header['team_id'] = $this->t('Ext Team ID');
    $header['name'] = $this->t('Name');
    $header['nickname'] = $this->t('Nickname');
    return $header + parent::buildHeader();
  }

  /**
   * {@inheritdoc}
   */
  public function buildRow(EntityInterface $entity) {
    /* @var \Drupal\acme_nfl\Entity\NflTeam $entity */
    $row['team_id'] = $entity->team_id->value;
    $row['name'] = Link::createFromRoute(
      $entity->label(),
      'entity.nfl_team.edit_form',
      ['nfl_team' => $entity->id()]
    );
    $row['nickname'] = $entity->nickname->value;
    return $row + parent::buildRow($entity);
  }

}
