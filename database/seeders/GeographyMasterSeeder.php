<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\District;
use App\Models\State;
use Illuminate\Database\Seeder;

class GeographyMasterSeeder extends Seeder
{
    public function run()
    {
        // Sample states (add more as needed)
        $states = [
            ['name' => 'Maharashtra', 'code' => 'MH'],
            ['name' => 'Karnataka', 'code' => 'KA'],
            ['name' => 'Tamil Nadu', 'code' => 'TN'],
            ['name' => 'Delhi', 'code' => 'DL'],
        ];

        foreach ($states as $stateData) {
            $state = State::create($stateData);

            // Sample districts per state
            $districts = $this->getDistrictsForState($state->code);
            
            foreach ($districts as $districtName) {
                $district = District::create([
                    'state_id' => $state->id,
                    'name' => $districtName,
                ]);

                // Sample cities per district
                $cities = $this->getCitiesForDistrict($state->code, $districtName);
                
                foreach ($cities as $cityName) {
                    City::create([
                        'district_id' => $district->id,
                        'name' => $cityName,
                    ]);
                }
            }
        }
    }

    private function getDistrictsForState($stateCode)
    {
        $districts = [
            'MH' => ['Mumbai', 'Pune', 'Nagpur', 'Thane'],
            'KA' => ['Bangalore Urban', 'Mysore', 'Mangalore'],
            'TN' => ['Chennai', 'Coimbatore', 'Madurai'],
            'DL' => ['Central Delhi', 'North Delhi', 'South Delhi'],
        ];

        return $districts[$stateCode] ?? [];
    }

    private function getCitiesForDistrict($stateCode, $districtName)
    {
        $cities = [
            'Mumbai' => ['Mumbai', 'Navi Mumbai', 'Thane'],
            'Pune' => ['Pune', 'Pimpri-Chinchwad'],
            'Bangalore Urban' => ['Bangalore', 'Whitefield'],
            'Chennai' => ['Chennai', 'Tambaram'],
            'Central Delhi' => ['Connaught Place', 'Karol Bagh'],
        ];

        return $cities[$districtName] ?? [$districtName];
    }
}
