<?php

namespace Drupal\mochimono\Entity;

use Drupal\Core\Entity\Attribute\ContentEntityType;
use Drupal\Core\Entity\ContentEntityBase;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * 持ち物を表すコンテンツエンティティを定義する.
 */
#[ContentEntityType(
  id: 'mochimono_item',
  label: new TranslatableMarkup('持ち物'),
  base_table: 'mochimono_item',
  entity_keys: [
    'id' => 'id',
    'uuid' => 'uuid',
    'label' => 'name',
  ],
)]
class Item extends ContentEntityBase {

  /**
   * {@inheritdoc}
   */
  public static function baseFieldDefinitions(EntityTypeInterface $entity_type): array {
    $fields = parent::baseFieldDefinitions($entity_type);

    $fields['name'] = BaseFieldDefinition::create('string')
      ->setLabel(new TranslatableMarkup('持ち物名'))
      ->setSetting('max_length', 30)
      ->setRequired(TRUE);

    $fields['pattern'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel(new TranslatableMarkup('持ち物パターン'))
      ->setSetting('target_type', 'node')
      ->setSetting('handler', 'default:node')
      ->setSetting('handler_settings', [
        'target_bundles' => ['pattern' => 'pattern'],
      ])
      ->setRequired(TRUE);

    $fields['is_checked'] = BaseFieldDefinition::create('boolean')
      ->setLabel(new TranslatableMarkup('チェック済み'))
      ->setDefaultValue(FALSE);

    $fields['position'] = BaseFieldDefinition::create('integer')
      ->setLabel(new TranslatableMarkup('表示順'))
      ->setSetting('min', 0)
      ->setDefaultValue(0);

    $fields['icon_key'] = BaseFieldDefinition::create('string')
      ->setLabel(new TranslatableMarkup('アイコン'))
      ->setSetting('max_length', 40)
      ->setDefaultValue('other');

    $fields['created'] = BaseFieldDefinition::create('created')
      ->setLabel(new TranslatableMarkup('作成日時'));

    $fields['changed'] = BaseFieldDefinition::create('changed')
      ->setLabel(new TranslatableMarkup('更新日時'));

    return $fields;
  }

}
