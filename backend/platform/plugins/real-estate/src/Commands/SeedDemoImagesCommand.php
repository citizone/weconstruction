<?php

namespace Botble\RealEstate\Commands;

use Botble\Ads\Models\Ads;
use Botble\Base\Enums\BaseStatusEnum;
use Botble\Location\Models\City;
use Botble\Location\Models\Country;
use Botble\Location\Models\State;
use Botble\RealEstate\Models\Category;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Idempotent, re-runnable demo-data seeder that populates real-estate CATEGORIES, location CITIES and
 * home-banner ADS with free Unsplash real-estate photos so the mobile API serves working image URLs.
 *
 * Absolute Unsplash URLs are stored directly in the image columns (RvMedia::getImageUrl passes
 * absolute http(s) URLs through unchanged), so no local storage/download is required.
 */
#[AsCommand('cli:real-estate-seed-images', 'Seed demo images for real-estate categories, cities and home banners')]
class SeedDemoImagesCommand extends Command
{
    private const IMG = '?w=800&q=80&fm=jpg&fit=crop';

    private const BASE = 'https://images.unsplash.com/';

    /**
     * Keyword => themed Unsplash photo id. First matching keyword in the category name wins, so more
     * specific keywords (e.g. "townhouse") MUST precede broader ones (e.g. "house").
     */
    private array $categoryImages = [
        'apartment' => 'photo-1560518883-ce09059eeffa',
        'villa' => 'photo-1568605114967-8130f3a36994',
        'townhouse' => 'photo-1570129477492-45c003edd2be',
        'house' => 'photo-1512917774080-9991f1c4c750',
        'office' => 'photo-1497366216548-37526070297c',
        'commercial' => 'photo-1497366216548-37526070297c',
        'land' => 'photo-1500382017468-9049fed747ef',
    ];

    private string $categoryFallback = 'photo-1512917774080-9991f1c4c750';

    /** Default categories to bootstrap when the taxonomy is empty. */
    private array $defaultCategories = ['Apartment', 'Villa', 'House', 'Office', 'Townhouse', 'Land'];

    /** Rotated skyline photos assigned to cities lacking an image. */
    private array $cityImages = [
        'photo-1449824913935-59a10b8d2000',
        'photo-1477959858617-67f85cf4f1df',
        'photo-1518391846015-55a9cc003b25',
        'photo-1514565131-fce0801e5785',
        'photo-1444723121867-7a241cacace9',
        'photo-1480714378408-67cf0d13bc1b',
    ];

    /** Default cities to bootstrap when none exist. */
    private array $defaultCities = ['New York', 'Los Angeles', 'Chicago', 'Miami', 'San Francisco', 'Seattle'];

    /** Home banner hero photos (key => [name, photo id]). */
    private array $bannerImages = [
        'home-banner-1' => ['Find Your Dream Home', 'photo-1600585154340-be6161a56a0c'],
        'home-banner-2' => ['Modern Living Spaces', 'photo-1600596542815-ffad4c1539a9'],
        'home-banner-3' => ['Luxury Properties', 'photo-1613490493576-7fde63acd811'],
    ];

    public function handle(): int
    {
        $this->seedCategories();
        $this->seedCities();
        $this->seedBanners();

        $this->components->info('Demo images seeded successfully.');

        return self::SUCCESS;
    }

    private function url(string $photoId): string
    {
        return self::BASE . $photoId . self::IMG;
    }

    private function seedCategories(): void
    {
        if (Category::query()->count() === 0) {
            foreach ($this->defaultCategories as $order => $name) {
                Category::query()->create([
                    'name' => $name,
                    'status' => BaseStatusEnum::PUBLISHED,
                    'order' => $order,
                ]);
            }
        }

        Category::query()->get()->each(function (Category $category): void {
            $name = strtolower((string) $category->name);
            $photoId = $this->categoryFallback;

            foreach ($this->categoryImages as $keyword => $id) {
                if (str_contains($name, $keyword)) {
                    $photoId = $id;

                    break;
                }
            }

            $category->image = $this->url($photoId);
            $category->save();
        });

        $this->components->info(sprintf('Categories processed: %d', Category::query()->count()));
    }

    private function seedCities(): void
    {
        if (! is_plugin_active('location')) {
            $this->components->warn('Location plugin inactive - skipping cities.');

            return;
        }

        if (City::query()->count() === 0) {
            $country = Country::query()->firstOrCreate(
                ['code' => 'US'],
                ['name' => 'United States', 'nationality' => 'American', 'status' => BaseStatusEnum::PUBLISHED, 'order' => 0]
            );

            $state = State::query()->firstOrCreate(
                ['name' => 'Demo State', 'country_id' => $country->getKey()],
                ['abbreviation' => 'DS', 'status' => BaseStatusEnum::PUBLISHED, 'order' => 0]
            );

            foreach ($this->defaultCities as $order => $name) {
                City::query()->create([
                    'name' => $name,
                    'state_id' => $state->getKey(),
                    'country_id' => $country->getKey(),
                    'status' => BaseStatusEnum::PUBLISHED,
                    'order' => $order,
                ]);
            }
        }

        $index = 0;
        City::query()->get()->each(function (City $city) use (&$index): void {
            if (! $city->image) {
                $city->image = $this->url($this->cityImages[$index % count($this->cityImages)]);
                $city->save();
                $index++;
            }
        });

        $this->components->info(sprintf('Cities processed: %d', City::query()->count()));
    }

    private function seedBanners(): void
    {
        if (! is_plugin_active('ads')) {
            $this->components->warn('Ads plugin inactive - skipping home banners.');

            return;
        }

        $order = 0;
        foreach ($this->bannerImages as $key => [$name, $photoId]) {
            Ads::query()->updateOrCreate(
                ['key' => $key],
                [
                    'name' => $name,
                    'image' => $this->url($photoId),
                    'url' => '/',
                    'location' => 'not_set',
                    'status' => BaseStatusEnum::PUBLISHED,
                    'expired_at' => Carbon::now()->addYears(5),
                    'order' => $order++,
                    'open_in_new_tab' => false,
                ]
            );
        }

        $this->components->info(sprintf('Home banners processed: %d', count($this->bannerImages)));
    }
}
