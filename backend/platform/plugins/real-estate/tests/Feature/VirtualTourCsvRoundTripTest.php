<?php

namespace Botble\RealEstate\Tests\Feature;

use Botble\Base\Facades\MetaBox;
use Botble\RealEstate\Exporters\ProjectExporter;
use Botble\RealEstate\Exporters\PropertyExporter;
use Botble\RealEstate\Importers\ProjectImporter;
use Botble\RealEstate\Importers\PropertyImporter;
use Botble\RealEstate\Models\Property;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * virtual_tour_url has to survive CSV export -> import unchanged, and the importer has to reject
 * unsafe values on its own: an import is a writer that never passes through the form request, so it
 * cannot lean on the form's validation.
 */
class VirtualTourCsvRoundTripTest extends TestCase
{
    use DatabaseTransactions;

    protected function columnNames(object $importerOrExporter, string $method): array
    {
        return array_map(
            fn ($column) => $column->getName(),
            $importerOrExporter->{$method}()
        );
    }

    public function testPropertyImporterExposesTheColumn(): void
    {
        $this->assertContains('virtual_tour_url', $this->columnNames(new PropertyImporter(), 'columns'));
    }

    public function testProjectImporterExposesTheColumn(): void
    {
        $this->assertContains('virtual_tour_url', $this->columnNames(new ProjectImporter(), 'columns'));
    }

    public function testPropertyExporterExposesTheColumn(): void
    {
        $this->assertContains('virtual_tour_url', $this->columnNames(new PropertyExporter(), 'columns'));
    }

    public function testProjectExporterExposesTheColumn(): void
    {
        $this->assertContains('virtual_tour_url', $this->columnNames(new ProjectExporter(), 'columns'));
    }

    public function testValueSurvivesAWriteAndReadBackUnchanged(): void
    {
        $property = Property::query()->create([
            'name' => 'Tour round trip',
            'status' => 'selling',
            'moderation_status' => 'approved',
        ]);

        $url = 'https://my.matterport.com/show/?m=SxQL3iGyoDo';

        // What the importer now does.
        MetaBox::saveMetaBoxData($property, 'virtual_tour_url', $url);

        $property->unsetRelation('metadata');

        // What the exporter reads back.
        $this->assertSame($url, $property->getMetaData('virtual_tour_url', true));
    }

    public function testClearingTheColumnRemovesTheValue(): void
    {
        $property = Property::query()->create([
            'name' => 'Tour cleared',
            'status' => 'selling',
            'moderation_status' => 'approved',
        ]);

        MetaBox::saveMetaBoxData($property, 'virtual_tour_url', 'https://kuula.co/share/x');
        MetaBox::deleteMetaData($property, 'virtual_tour_url');

        $property->unsetRelation('metadata');

        $this->assertSame('', $property->getMetaData('virtual_tour_url', true));
    }

    protected function importRuleFor(string $column): array
    {
        foreach ((new PropertyImporter())->columns() as $importColumn) {
            if ($importColumn->getName() === $column) {
                return (array) $importColumn->getRules();
            }
        }

        $this->fail("Import column {$column} not found.");
    }

    public static function unsafeValueProvider(): array
    {
        return [
            'javascript' => ['javascript:alert(1)'],
            'data' => ['data:text/html,<script>alert(1)</script>'],
            'plain http' => ['http://my.matterport.com/x'],
            'not a url' => ['nonsense'],
            'too long' => ['https://my.matterport.com/x' . str_repeat('a', 400)],
        ];
    }

    #[DataProvider('unsafeValueProvider')]
    public function testImporterRejectsUnsafeValues(string $value): void
    {
        $rules = $this->importRuleFor('virtual_tour_url');

        $this->assertTrue(
            Validator::make(['virtual_tour_url' => $value], ['virtual_tour_url' => $rules])->fails(),
            sprintf('Importer should reject "%s".', $value)
        );
    }

    public function testImporterAcceptsAnHttpsTourUrl(): void
    {
        $rules = $this->importRuleFor('virtual_tour_url');

        $this->assertFalse(
            Validator::make(
                ['virtual_tour_url' => 'https://my.matterport.com/show/?m=abc'],
                ['virtual_tour_url' => $rules]
            )->fails()
        );
    }
}
