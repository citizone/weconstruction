<?php

namespace Botble\RealEstate\Tests\Feature\Api;

use Botble\Base\Enums\BaseStatusEnum;
use Botble\RealEstate\Enums\ProjectStatusEnum;
use Botble\RealEstate\Enums\PropertyPeriodEnum;
use Botble\RealEstate\Enums\PropertyStatusEnum;
use Botble\RealEstate\Enums\PropertyTypeEnum;
use Botble\RealEstate\Models\Category;
use Botble\RealEstate\Models\Package;
use Botble\RealEstate\Models\Project;
use Botble\RealEstate\Models\Property;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectPropertySlugResolutionTest extends TestCase
{
    use RefreshDatabase;

    public function testCanFindProjectByIdAndName(): void
    {
        $project = new Project();
        $project->forceFill([
            'name' => 'Landmark 81',
            'status' => ProjectStatusEnum::SELLING,
        ]);
        $project->save();

        // 1. By numeric ID
        $responseId = $this->getJson('/api/v1/projects/' . $project->id);
        $responseId->assertOk()
            ->assertJsonPath('data.name', 'Landmark 81');

        // 2. By slug/name fallback
        $responseSlug = $this->getJson('/api/v1/projects/landmark-81');
        $responseSlug->assertOk()
            ->assertJsonPath('data.name', 'Landmark 81');
    }

    public function testCanFindPropertyByIdAndName(): void
    {
        $property = new Property();
        $property->forceFill([
            'name' => 'Luxury Penthouse',
            'type' => PropertyTypeEnum::SALE,
            'status' => PropertyStatusEnum::SELLING,
            'moderation_status' => 'approved',
            'period' => PropertyPeriodEnum::MONTH,
        ]);
        $property->save();

        // 1. By numeric ID
        $responseId = $this->getJson('/api/v1/properties/' . $property->id);
        $responseId->assertOk()
            ->assertJsonPath('data.name', 'Luxury Penthouse');

        // 2. By slug/name fallback
        $responseSlug = $this->getJson('/api/v1/properties/luxury-penthouse');
        $responseSlug->assertOk()
            ->assertJsonPath('data.name', 'Luxury Penthouse');
    }

    public function testCanGetPropertiesOfProject(): void
    {
        $project = new Project();
        $project->forceFill([
            'name' => 'Ocean Park',
            'status' => ProjectStatusEnum::SELLING,
        ]);
        $project->save();

        $property = new Property();
        $property->forceFill([
            'name' => 'Ocean Suite 1',
            'project_id' => $project->id,
            'type' => PropertyTypeEnum::SALE,
            'status' => PropertyStatusEnum::SELLING,
            'moderation_status' => 'approved',
            'period' => PropertyPeriodEnum::MONTH,
        ]);
        $property->save();

        $response = $this->getJson('/api/v1/projects/' . $project->id . '/properties');
        $response->assertOk();
    }

    public function testCanGetCategoryAndItsProperties(): void
    {
        $category = new Category();
        $category->forceFill([
            'name' => 'Villa Collection',
            'status' => BaseStatusEnum::PUBLISHED,
        ]);
        $category->save();

        $responseCat = $this->getJson('/api/v1/categories/' . $category->id);
        $responseCat->assertOk()
            ->assertJsonPath('data.name', 'Villa Collection');

        $responseProps = $this->getJson('/api/v1/categories/' . $category->id . '/properties');
        $responseProps->assertOk();
    }

    public function testCanGetPublicPackages(): void
    {
        $package = new Package();
        $package->forceFill([
            'name' => 'VIP Member',
            'price' => 199,
            'number_of_listings' => 10,
            'status' => BaseStatusEnum::PUBLISHED,
        ]);
        $package->save();

        $response = $this->getJson('/api/v1/packages');
        $response->assertOk()
            ->assertJsonStructure(['data']);
    }
}

