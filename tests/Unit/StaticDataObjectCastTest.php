<?php

declare(strict_types=1);

namespace LaravelUtils\StaticDataObject\Tests\Unit;

use Carbon\CarbonImmutable;
use LaravelUtils\StaticDataObject\Exceptions\InvalidCastException;
use LaravelUtils\StaticDataObject\StaticDataObject;
use LaravelUtils\StaticDataObject\Tests\Fixtures\CastStaticDataObject;
use LaravelUtils\StaticDataObject\Tests\Fixtures\ItemStatus;
use LaravelUtils\StaticDataObject\Tests\Fixtures\NonBackedStatus;
use LaravelUtils\StaticDataObject\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionProperty;

#[CoversClass(StaticDataObject::class)]
final class StaticDataObjectCastTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir().'/static-data-object-'.bin2hex(random_bytes(8));
        mkdir($this->directory, 0777, true);

        config(['static-data-object.path' => $this->directory]);

        (new ReflectionProperty(StaticDataObject::class, 'cache'))->setValue(null, []);

        CastStaticDataObject::useDataFile('casts.json');
        CastStaticDataObject::useCasts([]);
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->directory);

        parent::tearDown();
    }

    public function test_values_are_cast_to_the_declared_property_types(): void
    {
        $this->writeEntries([$this->entry()]);

        $item = CastStaticDataObject::get('one');

        $this->assertNotNull($item);
        $this->assertSame('one', $item->id);
        $this->assertTrue($item->active);
        $this->assertSame(3, $item->count);
        $this->assertSame(4.5, $item->rating);
        $this->assertSame('alpha', $item->code);
        $this->assertInstanceOf(CarbonImmutable::class, $item->startsAt);
        $this->assertSame('2024-01-01 10:30:00', $item->startsAt->format('Y-m-d H:i:s'));
        $this->assertSame(ItemStatus::Published, $item->status);
        $this->assertNull($item->optional);
        $this->assertSame(['a' => 1], $item->untyped);
        $this->assertSame(['a', 'b'], $item->tags);
    }

    public function test_float_property_accepts_an_integer_number(): void
    {
        $this->writeEntries([$this->entry(['rating' => 4])]);

        $item = CastStaticDataObject::get('one');

        $this->assertNotNull($item);
        $this->assertSame(4.0, $item->rating);
    }

    public function test_date_only_string_gives_midnight(): void
    {
        $this->writeEntries([$this->entry(['startsAt' => '2024-01-01'])]);

        $item = CastStaticDataObject::get('one');

        $this->assertNotNull($item);
        $this->assertSame('2024-01-01 00:00:00', $item->startsAt->format('Y-m-d H:i:s'));
    }

    public function test_casts_list_applies_a_cast_to_a_property_without_a_declared_type(): void
    {
        CastStaticDataObject::useCasts(['untyped' => ItemStatus::class]);
        $this->writeEntries([$this->entry(['untyped' => 'draft'])]);

        $item = CastStaticDataObject::get('one');

        $this->assertNotNull($item);
        $this->assertSame(ItemStatus::Draft, $item->untyped);
    }

    public function test_date_alias_returns_carbon_immutable(): void
    {
        CastStaticDataObject::useCasts(['untyped' => 'date']);
        $this->writeEntries([$this->entry(['untyped' => '2024-05-06'])]);

        $item = CastStaticDataObject::get('one');

        $this->assertNotNull($item);
        $this->assertInstanceOf(CarbonImmutable::class, $item->untyped);
        $this->assertSame('2024-05-06 00:00:00', $item->untyped->format('Y-m-d H:i:s'));
    }

    #[DataProvider('booleanValues')]
    public function test_boolean_property_accepts_loose_values(mixed $raw, bool $expected): void
    {
        $this->writeEntries([$this->entry(['active' => $raw])]);

        $item = CastStaticDataObject::get('one');

        $this->assertNotNull($item);
        $this->assertSame($expected, $item->active);
    }

    /**
     * @return array<string, array{mixed, bool}>
     */
    public static function booleanValues(): array
    {
        return [
            'true' => [true, true],
            'false' => [false, false],
            'int one' => [1, true],
            'int zero' => [0, false],
            'string one' => ['1', true],
            'string zero' => ['0', false],
        ];
    }

    public function test_boolean_property_rejects_other_values(): void
    {
        $this->writeEntries([$this->entry(['active' => 'true'])]);

        $this->expectException(InvalidCastException::class);

        CastStaticDataObject::all();
    }

    public function test_integer_property_rejects_a_numeric_string(): void
    {
        $this->writeEntries([$this->entry(['count' => '42'])]);

        $this->expectException(InvalidCastException::class);

        CastStaticDataObject::all();
    }

    public function test_integer_property_rejects_a_float(): void
    {
        $this->writeEntries([$this->entry(['count' => 1.5])]);

        $this->expectException(InvalidCastException::class);

        CastStaticDataObject::all();
    }

    public function test_float_property_rejects_a_string(): void
    {
        $this->writeEntries([$this->entry(['rating' => '4.5'])]);

        $this->expectException(InvalidCastException::class);

        CastStaticDataObject::all();
    }

    public function test_string_property_rejects_a_number(): void
    {
        $this->writeEntries([$this->entry(['code' => 7])]);

        $this->expectException(InvalidCastException::class);

        CastStaticDataObject::all();
    }

    public function test_unknown_enum_value_throws(): void
    {
        $this->writeEntries([$this->entry(['status' => 'archived'])]);

        $this->expectException(InvalidCastException::class);

        CastStaticDataObject::all();
    }

    public function test_null_for_a_non_nullable_property_throws(): void
    {
        $this->writeEntries([$this->entry(['count' => null])]);

        $this->expectException(InvalidCastException::class);

        CastStaticDataObject::all();
    }

    public function test_invalid_date_throws(): void
    {
        $this->writeEntries([$this->entry(['startsAt' => 'not a date'])]);

        $this->expectException(InvalidCastException::class);

        CastStaticDataObject::all();
    }

    public function test_casts_list_rejects_a_non_backed_enum(): void
    {
        CastStaticDataObject::useCasts(['untyped' => NonBackedStatus::class]);
        $this->writeEntries([$this->entry()]);

        $this->expectException(InvalidCastException::class);

        CastStaticDataObject::all();
    }

    public function test_casts_list_rejects_an_unknown_cast(): void
    {
        CastStaticDataObject::useCasts(['untyped' => 'integer_list']);
        $this->writeEntries([$this->entry()]);

        $this->expectException(InvalidCastException::class);

        CastStaticDataObject::all();
    }

    public function test_casts_list_rejects_a_non_string_cast(): void
    {
        CastStaticDataObject::useCasts(['untyped' => 8]);
        $this->writeEntries([$this->entry()]);

        $this->expectException(InvalidCastException::class);

        CastStaticDataObject::all();
    }

    public function test_exception_message_names_file_entry_field_and_type(): void
    {
        $this->writeEntries([$this->entry(), $this->entry(['id' => 'two', 'count' => 'many'])]);

        try {
            CastStaticDataObject::all();
            $this->fail('The cast error was not raised.');
        } catch (InvalidCastException $exception) {
            $message = $exception->getMessage();

            $this->assertStringContainsString($this->directory.'/casts.json', $message);
            $this->assertStringContainsString('entry 1', $message);
            $this->assertStringContainsString('[count]', $message);
            $this->assertStringContainsString('[integer]', $message);
            $this->assertStringContainsString('[string]', $message);
        }
    }

    public function test_missing_field_leaves_property_unset(): void
    {
        $entry = $this->entry();
        unset($entry['code']);
        $this->writeEntries([$entry]);

        $item = CastStaticDataObject::get('one');

        $this->assertNotNull($item);
        $this->assertFalse((new ReflectionProperty(CastStaticDataObject::class, 'code'))->isInitialized($item));
    }

    public function test_primary_key_stays_raw(): void
    {
        CastStaticDataObject::useCasts(['id' => 'integer']);
        $this->writeEntries([$this->entry(['id' => 'one'])]);

        $item = CastStaticDataObject::get('one');

        $this->assertNotNull($item);
        $this->assertSame('one', $item->id);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function entry(array $overrides = []): array
    {
        return [
            'id' => 'one',
            'active' => true,
            'count' => 3,
            'rating' => 4.5,
            'code' => 'alpha',
            'startsAt' => '2024-01-01T10:30:00Z',
            'status' => 'published',
            'optional' => null,
            'untyped' => ['a' => 1],
            'tags' => ['a', 'b'],
            ...$overrides,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $entries
     */
    private function writeEntries(array $entries): void
    {
        $path = $this->directory.'/casts.json';
        file_put_contents($path, json_encode($entries, JSON_THROW_ON_ERROR));
    }

    private function removeDirectory(string $directory): void
    {
        foreach (glob($directory.'/*') ?: [] as $path) {
            unlink($path);
        }

        rmdir($directory);
    }
}
