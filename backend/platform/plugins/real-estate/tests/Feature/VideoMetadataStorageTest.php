<?php

namespace Botble\RealEstate\Tests\Feature;

use Botble\Base\Facades\MetaBox;
use Botble\RealEstate\Models\Property;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Guards the metadata write contract the CSV importer used to break.
 *
 * meta_value is cast to json and readers take $field->meta_value[0], so values must be stored wrapped
 * in an array. Writing the row directly with a bare string used to make every imported video URL read
 * back as its first character.
 */
class VideoMetadataStorageTest extends TestCase
{
    use DatabaseTransactions;

    protected function makeProperty(): Property
    {
        return Property::query()->create([
            'name' => 'Metadata test property',
            'status' => 'selling',
            'moderation_status' => 'approved',
        ]);
    }

    public function testSavedVideoUrlIsReadBackIntact(): void
    {
        $property = $this->makeProperty();
        $url = 'https://www.youtube.com/watch?v=dQw4w9WgXcQ';

        MetaBox::saveMetaBoxData($property, 'video_url', $url);

        $property->unsetRelation('metadata');

        $this->assertSame($url, $property->getMetaData('video_url', true));
    }

    public function testUnwrappedMetaValueIsTheBugTheImporterUsedToProduce(): void
    {
        $property = $this->makeProperty();
        $url = 'https://www.youtube.com/watch?v=dQw4w9WgXcQ';

        // Exactly what the old importer did: create the row with a bare string.
        $property->metadata()->create([
            'meta_key' => 'video_url',
            'meta_value' => $url,
        ]);

        $property->unsetRelation('metadata');

        // Documents the failure mode: the reader returns the first character, not the URL.
        $this->assertSame('h', $property->getMetaData('video_url', true));
    }

    public function testSaveMetaBoxDataIsIdempotent(): void
    {
        $property = $this->makeProperty();

        MetaBox::saveMetaBoxData($property, 'video_url', 'https://youtu.be/aaaaaaaaaaa');
        MetaBox::saveMetaBoxData($property, 'video_url', 'https://youtu.be/bbbbbbbbbbb');

        $rows = DB::table('meta_boxes')
            ->where('meta_key', 'video_url')
            ->where('reference_id', $property->getKey())
            ->where('reference_type', Property::class)
            ->count();

        $this->assertSame(1, $rows);

        $property->unsetRelation('metadata');

        $this->assertSame('https://youtu.be/bbbbbbbbbbb', $property->getMetaData('video_url', true));
    }

    public function testDeletingMetaDataRemovesTheRow(): void
    {
        $property = $this->makeProperty();

        MetaBox::saveMetaBoxData($property, 'video_url', 'https://youtu.be/aaaaaaaaaaa');
        MetaBox::deleteMetaData($property, 'video_url');

        $property->unsetRelation('metadata');

        $this->assertSame('', $property->getMetaData('video_url', true));
    }
}
