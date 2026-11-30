<?php

namespace Drupal\Tests\mochimono\Kernel;

use Drupal\Component\Uuid\Uuid;
use Drupal\Core\Entity\Plugin\Validation\Constraint\ValidReferenceConstraint;
use Drupal\Core\Validation\Plugin\Validation\Constraint\LengthConstraint;
use Drupal\Core\Validation\Plugin\Validation\Constraint\NotNullConstraint;
use Drupal\Core\Validation\Plugin\Validation\Constraint\RangeConstraint;
use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\user\Entity\User;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * 持ち物の保存、入力検証、スキーマ更新を検証する.
 */
#[Group('mochimono')]
#[RunTestsInSeparateProcesses]
final class ItemStorageTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system', 'user', 'field', 'text', 'node', 'options', 'menu_ui',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installSchema('node', ['node_access']);
    $this->installConfig(['system', 'user', 'node']);
    $account = User::create(['name' => 'mochimono_kernel_admin', 'status' => 1]);
    $account->save();
    $this->container->get('current_user')->setAccount($account);
  }

  /**
   * モジュールを新規導入した場合の保存と既定値を検証する.
   */
  public function testItemDefaultsAndCheckUpdate(): void {
    self::assertFalse($this->container->get('module_handler')->moduleExists('path'));
    self::assertFalse($this->container->get('module_handler')->moduleExists('path_alias'));
    self::assertTrue($this->container->get('module_installer')->install(['mochimono']));
    $module_handler = $this->container->get('module_handler');
    self::assertTrue($module_handler->moduleExists('path'));
    self::assertTrue($module_handler->moduleExists('path_alias'));
    self::assertTrue($this->container->get('database')->schema()->tableExists('path_alias'));
    $this->assertInstalledItemSchema();

    $child = Node::create(['type' => 'child', 'title' => 'さくら']);
    $child->save();
    $pattern = $this->createSchoolPattern($child);

    $storage = $this->container->get('entity_type.manager')
      ->getStorage('mochimono_item');

    $item = $storage->create([
      'name' => '水筒',
      'pattern' => ['target_id' => $pattern->id()],
    ]);
    self::assertCount(0, $item->validate());
    $item->save();

    $id = $item->id();
    self::assertGreaterThan(0, (int) $id);
    self::assertTrue(Uuid::isValid($item->uuid()));
    $storage->resetCache([$id]);
    $saved = $storage->load($id);

    self::assertNotNull($saved);
    self::assertSame($item->uuid(), $saved->uuid());
    self::assertFalse($saved->hasField('uid'));
    self::assertSame('水筒', $saved->get('name')->value);
    self::assertSame('水筒', $saved->label());
    self::assertSame((int) $pattern->id(), (int) $saved->get('pattern')->target_id);
    self::assertNotNull($saved->get('is_checked')->value);
    self::assertSame(0, (int) $saved->get('is_checked')->value);
    self::assertNotNull($saved->get('position')->value);
    self::assertSame(0, (int) $saved->get('position')->value);
    self::assertSame('other', $saved->get('icon_key')->value);

    $request_time = $this->container->get('datetime.time')->getRequestTime();
    self::assertSame($request_time, (int) $saved->get('created')->value);
    self::assertSame($request_time, (int) $saved->get('changed')->value);

    $uuid = $saved->uuid();
    $name = $saved->get('name')->value;
    $pattern_reference = $saved->get('pattern')->getValue();
    $position = $saved->get('position')->getValue();
    $icon_key = $saved->get('icon_key')->getValue();
    $created = $saved->get('created')->getValue();

    $update_time = $request_time + 1;
    $this->container->get('request_stack')->getCurrentRequest()->server->set('REQUEST_TIME', $update_time);
    $saved->set('is_checked', TRUE);
    $saved->save();

    $storage->resetCache([$id]);
    $updated = $storage->load($id);

    self::assertNotNull($updated);
    self::assertSame(1, (int) $updated->get('is_checked')->value);
    self::assertSame($uuid, $updated->uuid());
    self::assertSame($name, $updated->get('name')->value);
    self::assertSame($pattern_reference, $updated->get('pattern')->getValue());
    self::assertSame($position, $updated->get('position')->getValue());
    self::assertSame($icon_key, $updated->get('icon_key')->getValue());
    self::assertSame($created, $updated->get('created')->getValue());
    self::assertSame($update_time, (int) $updated->get('changed')->value);
  }

  /**
   * フィールドごとの制約違反と正常な境界値を検証する.
   */
  public function testItemValidation(): void {
    $this->container->get('module_installer')->install(['mochimono']);
    $child = Node::create(['type' => 'child', 'title' => 'さくら']);
    $child->save();
    $pattern = $this->createSchoolPattern($child);

    $storage = $this->container->get('entity_type.manager')->getStorage('mochimono_item');
    $values = [
      'name' => str_repeat('水', 30),
      'pattern' => $pattern->id(),
      'position' => 0,
      'icon_key' => str_repeat('a', 40),
    ];
    self::assertCount(0, $storage->create($values)->validate());

    $cases = [
      'Missing name' => ['name', NULL, 'name', NotNullConstraint::class],
      'Long name' => ['name', str_repeat('水', 31), 'name.0.value', LengthConstraint::class],
      'Missing pattern' => ['pattern', NULL, 'pattern', NotNullConstraint::class],
      'Unknown node' => ['pattern', 999999, 'pattern.0.target_id', ValidReferenceConstraint::class],
      'Wrong bundle' => ['pattern', $child->id(), 'pattern.0.target_id', ValidReferenceConstraint::class],
      'Negative position' => ['position', -1, 'position.0.value', RangeConstraint::class],
      'Long icon key' => ['icon_key', str_repeat('a', 41), 'icon_key.0.value', LengthConstraint::class],
    ];
    foreach ($cases as $case => [$field, $value, $path, $constraint]) {
      $item = $storage->create([$field => $value] + $values);
      $actual = [];
      foreach ($item->validate() as $violation) {
        $actual[] = [$violation->getPropertyPath(), $violation->getConstraint()::class];
      }
      self::assertSame([[$path, $constraint]], $actual, $case);
    }
  }

  /**
   * M-04相当の設定とデータからの更新を検証する.
   */
  public function testUpdateFromM04(): void {
    // M-04相当の状態を作るため、モジュールを有効にして設定だけを導入する.
    $this->enableModules(['path_alias', 'path', 'mochimono']);
    $this->installEntitySchema('path_alias');
    $this->installConfig(['mochimono']);

    $child = Node::create(['type' => 'child', 'title' => 'さくら']);
    $child->save();
    $pattern = $this->createSchoolPattern($child);

    $database = $this->container->get('database');
    self::assertFalse($database->schema()->tableExists('mochimono_item'));
    $this->container->get('module_handler')->loadInclude('mochimono', 'install');
    $update_hook = 'mochimono_update_11101';
    self::assertIsCallable($update_hook);
    $update_hook();
    $this->assertInstalledItemSchema();

    $nodes = $this->container->get('entity_type.manager')->getStorage('node');
    self::assertEquals($child->toArray(), $nodes->loadUnchanged($child->id())->toArray());
    self::assertEquals($pattern->toArray(), $nodes->loadUnchanged($pattern->id())->toArray());

    $storage = $this->container->get('entity_type.manager')->getStorage('mochimono_item');
    $item = $storage->create(['name' => '水筒', 'pattern' => $pattern->id()]);
    self::assertCount(0, $item->validate());
    $item->save();
    $saved = $storage->loadUnchanged($item->id());
    self::assertSame('水筒', $saved->label());
    self::assertSame((int) $pattern->id(), (int) $saved->get('pattern')->target_id);
    self::assertSame(0, (int) $saved->get('is_checked')->value);
    self::assertSame(0, (int) $saved->get('position')->value);
    self::assertSame('other', $saved->get('icon_key')->value);
  }

  /**
   * 指定したChildに所属するPattern「学校」を作成する.
   */
  private function createSchoolPattern(Node $child): Node {
    $pattern = Node::create([
      'type' => 'pattern',
      'title' => '学校',
      'field_child' => $child->id(),
    ]);
    $pattern->save();
    return $pattern;
  }

  /**
   * 保存済みの定義と実際の列構成を現在の定義と照合する.
   */
  private function assertInstalledItemSchema(): void {
    $id = 'mochimono_item';
    $live = $this->container->get('entity_type.manager')->getDefinition($id);
    $updates = $this->container->get('entity.definition_update_manager');
    $installed = $updates->getEntityType($id);
    self::assertSame($live->getKeys(), $installed->getKeys());
    self::assertSame($live->getBaseTable(), $installed->getBaseTable());
    self::assertArrayNotHasKey($id, $updates->getChangeList());

    $repository = $this->container->get('entity.last_installed_schema.repository');
    $fields = $repository->getLastInstalledFieldStorageDefinitions($id);
    $live_fields = $this->container->get('entity_field.manager')->getFieldStorageDefinitions($id);
    self::assertSame(array_keys($live_fields), array_keys($fields));
    foreach ($live_fields as $name => $definition) {
      $field = $fields[$name];
      self::assertSame($definition->getType(), $field->getType(), $name);
      self::assertEquals($definition->getSettings(), $field->getSettings(), $name);
      self::assertSame($definition->isRequired(), $field->isRequired(), $name);
      self::assertSame($definition->isReadOnly(), $field->isReadOnly(), $name);
      self::assertSame($definition->getDefaultValueLiteral(), $field->getDefaultValueLiteral(), $name);
    }
    $database = $this->container->get('database');
    $schema = $database->schema();
    self::assertTrue($schema->tableExists($id));
    foreach (['id', 'uuid', 'name', 'pattern', 'is_checked', 'position', 'icon_key', 'created', 'changed'] as $column) {
      self::assertTrue($schema->fieldExists($id, $column), $column);
    }
    self::assertFalse($schema->fieldExists($id, 'uid'));
    self::assertFalse($schema->fieldExists($id, 'label'));

    if ($database->driver() === 'pgsql') {
      $columns = $database->query(
        'SELECT attname, pg_catalog.format_type(atttypid, atttypmod) AS type
         FROM pg_catalog.pg_attribute
         WHERE attrelid = to_regclass(:table) AND attnum > 0 AND NOT attisdropped
         ORDER BY attnum',
        [':table' => $database->getPrefix() . $id],
      )->fetchAllKeyed();
      self::assertSame([
        'id' => 'integer',
        'uuid' => 'character varying(128)',
        'name' => 'character varying(30)',
        'pattern' => 'bigint',
        'is_checked' => 'smallint',
        'position' => 'integer',
        'icon_key' => 'character varying(40)',
        'created' => 'integer',
        'changed' => 'integer',
      ], $columns);
      $keys = $database->query(
        "SELECT a.attname, CASE WHEN i.indisprimary THEN 'primary' WHEN i.indisunique THEN 'unique' ELSE 'index' END AS key_type
         FROM pg_catalog.pg_index i
         JOIN pg_catalog.pg_attribute a ON a.attrelid = i.indrelid AND a.attnum = ANY(i.indkey)
         WHERE i.indrelid = to_regclass(:table)
         ORDER BY a.attname",
        [':table' => $database->getPrefix() . $id],
      )->fetchAllKeyed();
      self::assertSame(['id' => 'primary', 'pattern' => 'index', 'uuid' => 'unique'], $keys);
    }
  }

}
