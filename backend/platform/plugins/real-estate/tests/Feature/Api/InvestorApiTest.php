<?php

namespace Botble\RealEstate\Tests\Feature\Api;

use Botble\Base\Enums\BaseStatusEnum;
use Botble\RealEstate\Enums\ProjectStatusEnum;
use Botble\RealEstate\Models\Investor;
use Botble\RealEstate\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvestorApiTest extends TestCase
{
    use RefreshDatabase;

    protected function createInvestor(string $name = 'Vingroup'): Investor
    {
        $investor = new Investor();
        $investor->forceFill([
            'name' => $name,
            'description' => 'Leading developer',
            'status' => BaseStatusEnum::PUBLISHED,
        ]);
        $investor->save();

        return $investor;
    }

    public function testCanListInvestors(): void
    {
        $this->createInvestor('Investor A');
        $this->createInvestor('Investor B');

        $response = $this->getJson('/api/v1/investors');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'name', 'description', 'avatar', 'projects_count'],
                ],
            ]);
    }

    public function testCanGetSingleInvestor(): void
    {
        $investor = $this->createInvestor('Investor Single');

        $response = $this->getJson('/api/v1/investors/' . $investor->id);

        $response->assertOk()
            ->assertJsonPath('data.id', $investor->id)
            ->assertJsonPath('data.name', 'Investor Single');
    }

    public function testCanGetProjectsOfInvestor(): void
    {
        $investor = $this->createInvestor('Investor With Projects');

        $project = new Project();
        $project->forceFill([
            'name' => 'Project Alpha',
            'investor_id' => $investor->id,
            'status' => ProjectStatusEnum::SELLING,
        ]);
        $project->save();

        $response = $this->getJson('/api/v1/investors/' . $investor->id . '/projects');

        $response->assertOk()
            ->assertJsonStructure(['data']);
    }

    public function testReturns404ForNonExistentInvestor(): void
    {
        $response = $this->getJson('/api/v1/investors/999999');

        $response->assertNotFound();
    }
}

