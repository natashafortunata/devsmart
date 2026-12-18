<?php

namespace Database\Factories;

use App\Models\MarketPrice;
use App\Models\MarketPriceUpload;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MarketPrice>
 */
class MarketPriceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'market_price_upload_id' => MarketPriceUpload::factory(),
            'type' => fn (array $attributes) => MarketPriceUpload::find($attributes['market_price_upload_id'])->type,
            'company_scope' => MarketPrice::ALL_COMPANIES,
            'brand' => fake()->randomElement(['SAMSUNG', 'XIAOMI', 'OPPO', 'VIVO']),
            'model' => 'GALAXY '.fake()->bothify('A##'),
            'series' => fake()->bothify('SM-A###E'),
            'ram' => (string) fake()->randomElement([4, 6, 8]),
            'storage' => (string) fake()->randomElement([64, 128, 256]),
            'price' => fake()->numberBetween(5, 60) * 100_000,
            'is_active' => true,
        ];
    }
}
