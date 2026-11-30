<?php

namespace Drupal\Tests\mochimono\Kernel;

use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * CIのテスト失敗検出を検証する.
 */
#[Group('mochimono')]
#[RunTestsInSeparateProcesses]
final class CiFailureProbeTest extends KernelTestBase {

  /**
   * 意図的にアサーションを失敗させる.
   */
  public function testIntentionalFailure(): void {
    self::assertSame(1, 2);
  }

}
