<?php

namespace Database\Factories;

use App\Enums\HpsType;
use App\Models\MarketPriceUpload;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MarketPriceUpload>
 */
class MarketPriceUploadFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => HpsType::Handphone,
            'file_name' => 'hps-'.fake()->date('Ymd').'.xlsx',
            'row_count' => 0,
            'is_active' => true,
        ];
    }

    public function laptop(): static
    {
        return $this->state(fn () => ['type' => HpsType::Laptop]);
    }
}
