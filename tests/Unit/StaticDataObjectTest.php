<?php

declare(strict_types=1);

namespace LaravelUtils\StaticDataObject\Tests\Unit;

use LaravelUtils\StaticDataObject\Exceptions\DataFileNotFoundException;
use LaravelUtils\StaticDataObject\Exceptions\DuplicatePrimaryKeyException;
use LaravelUtils\StaticDataObject\Exceptions\InvalidDataFileException;
use LaravelUtils\StaticDataObject\StaticDataObject;
use LaravelUtils\StaticDataObject\Tests\Fixtures\TestStaticDataObject;
use LaravelUtils\StaticDataObject\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use ReflectionProperty;

#[CoversClass(StaticDataObject::class)]
final class StaticDataObjectTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir().'/static-data-object-'.bin2hex(random_bytes(8));
        mkdir($this->directory, 0777, true);

        config(['static-data-object.path' => $this->directory]);

        (new ReflectionProperty(StaticDataObject::class, 'cache'))->setValue(null, []);

        TestStaticDataObject::useDataFile('items.json');
        TestStaticDataObject::usePrimaryKey('id');
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->directory);

        parent::tearDown();
    }

    public function test_get_returns_the_matching_instance(): void
    {
        $this->writeDataFile('items.json', [
            ['id' => 'ita', 'code' => 'IT', 'name' => 'Italy'],
        ]);

        $item = TestStaticDataObject::get('ita');

        $this->assertSame('Italy', $item?->name);
    }

    public function test_get_returns_null_for_an_unknown_key(): void
    {
        $this->writeDataFile('items.json', [
            ['id' => 'ita', 'code' => 'IT', 'name' => 'Italy'],
        ]);

        $this->assertNull(TestStaticDataObject::get('fra'));
    }

    public function test_all_returns_one_instance_per_entry(): void
    {
        $this->writeDataFile('items.json', [
            ['id' => 'ita', 'code' => 'IT', 'name' => 'Italy'],
            ['id' => 'fra', 'code' => 'FR', 'name' => 'France'],
        ]);

        $names = array_map(
            static fn (TestStaticDataObject $item): string => $item->name,
            TestStaticDataObject::all(),
        );

        $this->assertSame(['Italy', 'France'], $names);
    }

    public function test_primary_key_defaults_to_id(): void
    {
        $property = new ReflectionProperty(StaticDataObject::class, 'primaryKey');

        $this->assertSame('id', $property->getDefaultValue());
    }

    public function test_primary_key_can_be_overridden(): void
    {
        TestStaticDataObject::usePrimaryKey('code');
        $this->writeDataFile('items.json', [
            ['id' => 'ita', 'code' => 'IT', 'name' => 'Italy'],
        ]);

        $item = TestStaticDataObject::get('IT');

        $this->assertSame('Italy', $item?->name);
    }

    public function test_relative_directory_resolves_against_the_base_path(): void
    {
        config(['static-data-object.path' => 'relative/static-data']);
        TestStaticDataObject::useDataFile('geo/countries.json');

        $this->assertSame(
            base_path('relative/static-data/geo/countries.json'),
            TestStaticDataObject::path(),
        );
    }

    public function test_loaded_data_is_cached_per_class(): void
    {
        $this->writeDataFile('items.json', [
            ['id' => 'ita', 'code' => 'IT', 'name' => 'Italy'],
        ]);
        TestStaticDataObject::all();

        $this->writeDataFile('items.json', [
            ['id' => 'ita', 'code' => 'IT', 'name' => 'Italy'],
            ['id' => 'fra', 'code' => 'FR', 'name' => 'France'],
        ]);

        $this->assertCount(1, TestStaticDataObject::all());
    }

    public function test_missing_file_throws_an_exception(): void
    {
        $this->expectException(DataFileNotFoundException::class);

        TestStaticDataObject::all();
    }

    public function test_unreadable_file_throws_an_exception(): void
    {
        if (function_exists('posix_geteuid') && posix_geteuid() === 0) {
            $this->markTestSkipped('The root user can read any file.');
        }

        $path = $this->writeDataFile('items.json', [
            ['id' => 'ita', 'code' => 'IT', 'name' => 'Italy'],
        ]);
        chmod($path, 0);

        try {
            $this->expectException(InvalidDataFileException::class);
            TestStaticDataObject::all();
        } finally {
            chmod($path, 0644);
        }
    }

    public function test_invalid_json_throws_an_exception(): void
    {
        $this->writeRawFile('items.json', '{"id": ');

        $this->expectException(InvalidDataFileException::class);

        TestStaticDataObject::all();
    }

    public function test_non_list_root_throws_an_exception(): void
    {
        $this->writeRawFile('items.json', '{"id": "ita"}');

        $this->expectException(InvalidDataFileException::class);

        TestStaticDataObject::all();
    }

    public function test_missing_primary_key_field_throws_an_exception(): void
    {
        $this->writeDataFile('items.json', [
            ['code' => 'IT', 'name' => 'Italy'],
        ]);

        $this->expectException(InvalidDataFileException::class);

        TestStaticDataObject::all();
    }

    public function test_duplicate_primary_key_throws_on_first_load(): void
    {
        $this->writeDataFile('items.json', [
            ['id' => 'ita', 'code' => 'IT', 'name' => 'Italy'],
            ['id' => 'ita', 'code' => 'IT2', 'name' => 'Italy again'],
        ]);

        $this->expectException(DuplicatePrimaryKeyException::class);

        TestStaticDataObject::get('ita');
    }

    public function test_empty_list_returns_no_instances(): void
    {
        $this->writeDataFile('items.json', []);

        $this->assertSame([], TestStaticDataObject::all(), 'The list is empty.');
        $this->assertNull(TestStaticDataObject::get('ita'), 'No instance matches the key.');
    }

    /**
     * @param  list<array<string, mixed>>  $entries
     */
    private function writeDataFile(string $name, array $entries): string
    {
        return $this->writeRawFile($name, json_encode($entries, JSON_THROW_ON_ERROR));
    }

    private function writeRawFile(string $name, string $contents): string
    {
        $path = $this->directory.'/'.$name;
        file_put_contents($path, $contents);

        return $path;
    }

    private function removeDirectory(string $directory): void
    {
        foreach (glob($directory.'/*') ?: [] as $path) {
            unlink($path);
        }

        rmdir($directory);
    }
}
