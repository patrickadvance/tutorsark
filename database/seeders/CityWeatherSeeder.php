<?php

namespace Database\Seeders;

use App\Modules\School\SystemSettings\Enums\CityEnum;
use App\Modules\School\SystemSettings\Models\CityWeather;
use Illuminate\Database\Seeder;

class CityWeatherSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {

        foreach (CityEnum::cases() as $city) {
            $record = CityWeather::firstOrCreate(
                ['name' => $city->value],
                ['country_code' => 'NG'],
            );

            $record->updateWeatherReport();
        }
    }
}
