<?php

namespace Drupal\acme_nfl;

use Drupal\Core\Entity\EntityAccessControlHandler;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Access\AccessResult;

/**
 * Access controller for the NFL Team entity.
 *
 * @see \Drupal\acme_nfl\Entity\NflTeam.
 */
class NflTeamAccessControlHandler extends EntityAccessControlHandler {

  /**
   * {@inheritdoc}
   */
  protected function checkAccess(EntityInterface $entity, $operation, AccountInterface $account) {
    /** @var \Drupal\acme_nfl\Entity\NflTeamInterface $entity */

    switch ($operation) {
      case 'view':
        if (!$entity->isPublished()) {
          return AccessResult::allowedIfHasPermission($account, 'view unpublished nfl team entities');
        }
        return AccessResult::allowedIfHasPermission($account, 'view published nfl team entities');

      case 'update':
        return AccessResult::allowedIfHasPermission($account, 'edit nfl team entities');

      case 'delete':
        return AccessResult::allowedIfHasPermission($account, 'delete nfl team entities');
    }

    // Unknown operation, no opinion.
    return AccessResult::neutral();
  }

  /**
   * {@inheritdoc}
   */
  protected function checkCreateAccess(AccountInterface $account, array $context, $entity_bundle = NULL) {
    return AccessResult::allowedIfHasPermission($account, 'add nfl team entities');
  }

}
