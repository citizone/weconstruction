<?php

namespace Botble\RealEstate\Tests\Feature;

use Botble\ACL\Models\User;
use Botble\ACL\Services\ActivateUserService;
use Botble\Base\Events\CreatedContentEvent;
use Botble\Base\Events\UpdatedContentEvent;
use Botble\RealEstate\Models\Category;
use Botble\RealEstate\Models\Property;
use Botble\Slug\Models\Slug;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

/**
 * FormAbstract::saving() fires CreatedContentEvent / UpdatedContentEvent itself after the save
 * callback. The admin controllers used to fire it a second time inside the callback, so every
 * listener ran twice and the slug listener stored a duplicate "-1" slug for each new record.
 */
class ContentEventDispatchedOnceTest extends TestCase
{
    use DatabaseTransactions;

    protected array $dispatched = [];

    protected function setUp(): void
    {
        parent::setUp();

        $admin = new User();
        $admin->forceFill([
            'first_name' => 'Test',
            'last_name' => 'Admin',
            'email' => 'admin-' . uniqid() . '@example.com',
            'username' => 'admin' . uniqid(),
            'password' => 'password',
            'super_user' => 1,
        ])->save();

        // Botble's admin Authenticate middleware rejects users without an activation record.
        app(ActivateUserService::class)->activate($admin);

        $this->actingAs($admin);

        // Count dispatches without Event::fake(), so the real slug listener still runs.
        $this->dispatched = [];

        Event::listen(CreatedContentEvent::class, function (CreatedContentEvent $event): void {
            $this->dispatched[] = ['created', $event->data::class];
        });

        Event::listen(UpdatedContentEvent::class, function (UpdatedContentEvent $event): void {
            $this->dispatched[] = ['updated', $event->data::class];
        });
    }

    /**
     * Fields the admin property form always posts (checkboxes send a hidden 0).
     */
    protected function propertyPayload(array $data): array
    {
        return array_merge([
            'type' => 'sale',
            'period' => 'month',
            'status' => 'selling',
            'never_expired' => 0,
            'auto_renew' => 0,
        ], $data);
    }

    protected function countDispatched(string $type, string $class): int
    {
        return count(array_filter($this->dispatched, fn (array $item) => $item === [$type, $class]));
    }

    protected function slugCount(string $class, int|string $id): int
    {
        return Slug::query()->where('reference_type', $class)->where('reference_id', $id)->count();
    }

    public function testCreatingPropertyFiresCreatedEventOnceAndStoresOneSlug(): void
    {
        $this->post(route('property.store'), $this->propertyPayload([
            'name' => 'Single Slug Property',
            'is_slug_editable' => 1,
        ]))->assertSessionHasNoErrors();

        $property = Property::query()->where('name', 'Single Slug Property')->firstOrFail();

        $this->assertSame(1, $this->countDispatched('created', Property::class));
        $this->assertSame(1, $this->slugCount(Property::class, $property->getKey()));
    }

    public function testUpdatingPropertyFiresUpdatedEventOnce(): void
    {
        $property = Property::query()->create(['name' => 'Existing Property', 'author_id' => 1]);

        $this->post(route('property.update', $property->getKey()), $this->propertyPayload([
            'name' => 'Renamed Property',
        ]))->assertSessionHasNoErrors();

        $this->assertSame(1, $this->countDispatched('updated', Property::class));
    }

    public function testCreatingCategoryFiresCreatedEventOnceAndStoresOneSlug(): void
    {
        $this->post(route('property_category.store'), [
            'name' => 'Single Slug Category',
            'status' => 'published',
            'is_slug_editable' => 1,
        ])->assertSessionHasNoErrors();

        $category = Category::query()->where('name', 'Single Slug Category')->firstOrFail();

        $this->assertSame(1, $this->countDispatched('created', Category::class));
        $this->assertSame(1, $this->slugCount(Category::class, $category->getKey()));
    }
}
