<?php

namespace Botble\RealEstate\Tests\Feature;

use Botble\RealEstate\Models\Account;
use Botble\RealEstate\Models\Consult;
use Botble\RealEstate\Models\Project;
use Botble\RealEstate\Models\Property;
use Botble\Setting\Facades\Setting;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * "Send inquiries to admin only" keeps leads away from agents, and the agent-side consult scope
 * must stay grouped so chained constraints (findOrFail) are not bypassed by its OR clause.
 */
class ConsultAdminOnlyRoutingTest extends TestCase
{
    use DatabaseTransactions;

    protected Account $agent;

    protected Consult $firstConsult;

    protected Consult $secondConsult;

    protected function setUp(): void
    {
        parent::setUp();

        $this->agent = Account::query()->create([
            'first_name' => 'Test',
            'last_name' => 'Agent',
            'email' => 'agent-' . uniqid() . '@example.com',
            'username' => 'agent' . uniqid(),
            'password' => 'password',
        ]);

        $property = Property::query()->create(['name' => 'Agent Property']);
        $property->forceFill(['author_id' => $this->agent->getKey(), 'author_type' => Account::class])->save();

        $project = Project::query()->create(['name' => 'Agent Project']);
        $project->forceFill(['author_id' => $this->agent->getKey(), 'author_type' => Account::class])->save();

        // A project consult is needed: the ungrouped scope's OR sat on the project branch.
        $this->firstConsult = Consult::query()->create(['name' => 'Buyer One', 'email' => 'one@example.com', 'project_id' => $project->getKey()]);
        $this->secondConsult = Consult::query()->create(['name' => 'Buyer Two', 'email' => 'two@example.com', 'property_id' => $property->getKey()]);
    }

    protected function setAdminOnly(bool $enabled): void
    {
        Setting::set('real_estate_send_consults_to_admin_only', $enabled ? 1 : 0);
        Setting::save();
    }

    public function testAgentSeesConsultsOnOwnListingsByDefault(): void
    {
        $this->setAdminOnly(false);

        $this->assertSame(2, Consult::query()->whereAccount($this->agent)->count());
    }

    public function testAgentSeesNoConsultsWhenAdminOnlyEnabled(): void
    {
        $this->setAdminOnly(true);

        $this->assertSame(0, Consult::query()->whereAccount($this->agent)->count());
    }

    public function testFindOrFailReturnsRequestedConsultNotFirstMatch(): void
    {
        $this->setAdminOnly(false);

        $found = Consult::query()->whereAccount($this->agent)->findOrFail($this->secondConsult->getKey());

        $this->assertSame($this->secondConsult->getKey(), $found->getKey());
    }
}
