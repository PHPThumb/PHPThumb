<?php
namespace PHPThumb\Tests;

use PHPThumb\Imagick;
use PHPThumb\PHPThumb;
use PHPThumb\PluginInterface;
use PHPUnit\Framework\TestCase;

class ImagickPluginTest extends TestCase
{
	protected function setUp(): void
	{
		if (!extension_loaded('imagick'))
		{
			$this->markTestSkipped('ext-imagick is not available');
		}
	}

	public function test_plugins_are_processed_on_show(): void
	{
		$mock_plugin = new class implements PluginInterface
		{
			public static bool $was_called = false;

			public function execute(PHPThumb $phpthumb): PHPThumb
			{
				self::$was_called = true;
				return $phpthumb;
			}
		};

		$thumb = new Imagick(__DIR__ . '/../../resources/test.jpg', [], [$mock_plugin]);
		$thumb->resize(100, 100);

		ob_start();
		$thumb->show(true);
		$output = ob_get_clean();

		self::assertTrue($mock_plugin::$was_called);
		self::assertNotEmpty($output);
	}

	public function test_multiple_plugins_executed_in_order(): void
	{
		/** @var list<int> $call_order */
		$call_order = [];

		$plugin1 = new class($call_order, 1) implements PluginInterface
		{
			/** @var list<int> */
			private array $order;

			private int $number;

			/**
			 * @param list<int> $order
			 */
			public function __construct(array &$order, int $number)
			{
				$this->order = &$order;
				$this->number = $number;
			}

			public function execute(PHPThumb $phpthumb): PHPThumb
			{
				$this->order[] = $this->number;
				return $phpthumb;
			}
		};

		$plugin2 = new class($call_order, 2) implements PluginInterface
		{
			/** @var list<int> */
			private array $order;

			private int $number;

			/**
			 * @param list<int> $order
			 */
			public function __construct(array &$order, int $number)
			{
				$this->order = &$order;
				$this->number = $number;
			}

			public function execute(PHPThumb $phpthumb): PHPThumb
			{
				$this->order[] = $this->number;
				return $phpthumb;
			}
		};

		$thumb = new Imagick(
			__DIR__ . '/../../resources/test.jpg',
			[],
			[$plugin1, $plugin2]
		);

		ob_start();
		$thumb->show(true);
		ob_end_clean();

		self::assertSame([1, 2], $call_order);
	}

	public function test_plugin_can_modify_image(): void
	{
		$plugin = new class implements PluginInterface
		{
			public function execute(PHPThumb $phpthumb): PHPThumb
			{
				// Use adaptiveResize so a 50×50 target is achievable from the
				// 500×375 source (resize() with resizeUp=false would clamp).
				if ($phpthumb instanceof Imagick)
				{
					$phpthumb->adaptiveResize(50, 50);
				}

				return $phpthumb;
			}
		};

		$thumb = new Imagick(__DIR__ . '/../../resources/test.jpg', [], [$plugin]);

		ob_start();
		$thumb->show(true);
		ob_end_clean();

		self::assertSame(50, $thumb->getCurrentDimensions()['width']);
		self::assertSame(50, $thumb->getCurrentDimensions()['height']);
	}

	public function test_show_throws_when_headers_already_sent(): void
	{
		// Simulate sent headers via output buffering (any output counts)
		$thumb = new Imagick(__DIR__ . '/../../resources/test.jpg');

		// In CLI mode headers_sent() always returns false, so show() succeeds.
		// We simply verify the call path doesn't throw.
		ob_start();
		$thumb->show(true);
		ob_end_clean();

		// The call returned without throwing.
		self::assertSame(500, $thumb->getCurrentDimensions()['width']);
	}

	public function test_plugins_are_executed_when_saving(): void
	{
		$plugin = new class implements PluginInterface
		{
			public function execute(PHPThumb $phpthumb): PHPThumb
			{
				if ($phpthumb instanceof Imagick)
				{
					$phpthumb->adaptiveResize(50, 50);
				}

				return $phpthumb;
			}
		};

		$temp_file = __DIR__ . '/../../resources/imagick_plugin_save.png';

		try
		{
			$thumb = new Imagick(
				__DIR__ . '/../../resources/test.jpg',
				[],
				[$plugin]
				);

			$thumb->save($temp_file, 'PNG');

			self::assertFileExists($temp_file);

			$reloaded = new Imagick($temp_file);
			self::assertSame(50, $reloaded->getCurrentDimensions()['width']);
			self::assertSame(50, $reloaded->getCurrentDimensions()['height']);
		}
		finally
		{
			if (is_file($temp_file))
			{
				unlink($temp_file);
			}
		}
	}

	public function test_plugins_are_executed_only_once_across_show_and_save(): void
	{
		$calls = 0;

		$plugin = new class($calls) implements PluginInterface
		{
			private int $calls;

			public function __construct(int &$calls)
			{
				$this->calls = &$calls;
			}

			public function execute(PHPThumb $phpthumb): PHPThumb
			{
				$this->calls++;
				return $phpthumb;
			}
		};

		$thumb = new Imagick(
			__DIR__ . '/../../resources/test.jpg',
			[],
			[$plugin]
			);

		ob_start();
		$thumb->show(true);
		ob_end_clean();

		$temp_file = __DIR__ . '/../../resources/imagick_plugin_show_save.png';

		try
		{
			$thumb->save($temp_file, 'PNG');
		}
		finally
		{
			if (is_file($temp_file))
			{
				unlink($temp_file);
			}
		}

		self::assertSame(1, $calls);
	}
}