<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\State;
use App\Models\District;
use App\Models\City;
use Illuminate\Support\Facades\DB;

class GeographySeeder extends Seeder
{
    /**
     * Run the database seeds.
     * 
     * Seeds Indian geography data: States → Districts → Cities
     */
    public function run()
    {
        // Disable foreign key checks
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        // Clear existing data
        DB::table('provider_cities')->truncate();
        City::truncate();
        District::truncate();
        State::truncate();

        // Re-enable foreign key checks
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $this->seedIndianGeography();

        $this->command->info('Indian Geography data seeded successfully!');
    }

    private function seedIndianGeography()
    {
        $geography = [
            // New Zealand States/Regions with key cities
            [
                'state' => ['name' => 'Auckland', 'code' => 'AKL'],
                'districts' => [
                    [
                        'name' => 'Auckland City',
                        'cities' => ['Auckland', 'Newmarket', 'Ponsonby', 'Mount Eden']
                    ],
                    [
                        'name' => 'North Shore',
                        'cities' => ['North Shore', 'Takapuna', 'Devonport', 'Birkenhead']
                    ],
                    [
                        'name' => 'Waitakere',
                        'cities' => ['Waitakere', 'Henderson', 'New Lynn', 'Glen Eden']
                    ],
                ]
            ],
            [
                'state' => ['name' => 'Wellington', 'code' => 'WLG'],
                'districts' => [
                    [
                        'name' => 'Wellington City',
                        'cities' => ['Wellington', 'Mount Victoria', 'Courtenay Place', 'Newtown']
                    ],
                    [
                        'name' => 'Porirua',
                        'cities' => ['Porirua', 'Tawa', 'Mana', 'Paremata']
                    ],
                    [
                        'name' => 'Upper Hutt',
                        'cities' => ['Upper Hutt', 'Trentham', 'Silverstream', 'Maoribank']
                    ],
                    [
                        'name' => 'Lower Hutt',
                        'cities' => ['Lower Hutt', 'Petone', 'Naenae', 'Wainuiomata']
                    ],
                ]
            ],
            [
                'state' => ['name' => 'Canterbury', 'code' => 'CAN'],
                'districts' => [
                    [
                        'name' => 'Christchurch',
                        'cities' => ['Christchurch', 'Linwood', 'Riccarton', 'Spreydon']
                    ],
                    [
                        'name' => 'Selwyn',
                        'cities' => ['Rolleston', 'Prebbleton', 'Lincoln', 'Templeton']
                    ],
                    [
                        'name' => 'Waimakariri',
                        'cities' => ['Rangiora', 'Kaiapoi', 'Woodend', 'Pegasus']
                    ],
                ]
            ],
            [
                'state' => ['name' => 'Otago', 'code' => 'OTA'],
                'districts' => [
                    [
                        'name' => 'Dunedin',
                        'cities' => ['Dunedin', 'Mosgiel', 'Port Chalmers', 'Halfmoon Bay']
                    ],
                    [
                        'name' => 'Queenstown-Lakes',
                        'cities' => ['Queenstown', 'Arrowtown', 'Wanaka', 'Glenorchy']
                    ],
                    [
                        'name' => 'Central Otago',
                        'cities' => ['Clyde', 'Alexandra', 'Cromwell', 'Roxburgh']
                    ],
                ]
            ],
            [
                'state' => ['name' => 'Bay of Plenty', 'code' => 'BOP'],
                'districts' => [
                    [
                        'name' => 'Tauranga',
                        'cities' => ['Tauranga', 'Mount Maunganui', 'Papamoa', 'Greerton']
                    ],
                    [
                        'name' => 'Whakatane',
                        'cities' => ['Whakatane', 'Ōhope', 'Matata', 'Kawerau']
                    ],
                    [
                        'name' => 'Rotorua',
                        'cities' => ['Rotorua', 'Ngongotaha', 'Mamaku', 'Lake Haven']
                    ],
                ]
            ],
            [
                'state' => ['name' => 'Waikato', 'code' => 'WKO'],
                'districts' => [
                    [
                        'name' => 'Hamilton',
                        'cities' => ['Hamilton', 'Hamilton East', 'Frankton', 'Hillcrest']
                    ],
                    [
                        'name' => 'Waipa',
                        'cities' => ['Cambridge', 'Te Awamutu', 'Kihikihi', 'Ohaupo']
                    ],
                    [
                        'name' => 'Matamata-Piako',
                        'cities' => ['Matamata', 'Te Aroha', 'Morrinsville', 'Piako']
                    ],
                ]
            ],
            [
                'state' => ['name' => 'New Plymouth', 'code' => 'TGA'],
                'districts' => [
                    [
                        'name' => 'New Plymouth',
                        'cities' => ['New Plymouth', 'Waitara', 'Inglewood', 'Urenui']
                    ],
                    [
                        'name' => 'Stratford',
                        'cities' => ['Stratford', 'Normanby', 'Eltham', 'Whangamomona']
                    ],
                    [
                        'name' => 'South Taranaki',
                        'cities' => ['Hāwera', 'Patea', 'Manaia', 'Eltham']
                    ],
                ]
            ],
            [
                'state' => ['name' => 'Nelson', 'code' => 'NSN'],
                'districts' => [
                    [
                        'name' => 'Nelson City',
                        'cities' => ['Nelson', 'Richmond', 'Wakefield', 'Brightwater']
                    ],
                    [
                        'name' => 'Marlborough',
                        'cities' => ['Blenheim', 'Picton', 'Havelock', 'Seddon']
                    ],
                    [
                        'name' => 'Tasman',
                        'cities' => ['Motueka', 'Murchison', 'Takaka', 'Golden Bay']
                    ],
                ]
            ],
            [
                'state' => ['name' => 'Southland', 'code' => 'STL'],
                'districts' => [
                    [
                        'name' => 'Invercargill',
                        'cities' => ['Invercargill', 'Bluff', 'Winton', 'Riverton']
                    ],
                    [
                        'name' => 'Gore',
                        'cities' => ['Gore', 'Mataura', 'Lumsden', 'Athol']
                    ],
                    [
                        'name' => 'Southland District',
                        'cities' => ['Te Anau', 'Riverton', 'Tuatapere', 'Otautau']
                    ],
                ]
            ],
            [
                'state' => ['name' => 'Hawke\'s Bay', 'code' => 'HKB'],
                'districts' => [
                    [
                        'name' => 'Napier',
                        'cities' => ['Napier', 'Taradale', 'Greenmeadows', 'Onekawa']
                    ],
                    [
                        'name' => 'Hastings',
                        'cities' => ['Hastings', 'Havelock North', 'Flaxmere', 'Clive']
                    ],
                    [
                        'name' => 'Central Hawke\'s Bay',
                        'cities' => ['Waipukurau', 'Waipawa', 'Takapau', 'Ongaonga']
                    ],
                ]
            ],
            [
                'state' => ['name' => 'Northland', 'code' => 'NTL'],
                'districts' => [
                    [
                        'name' => 'Whangarei',
                        'cities' => ['Whangarei', 'Kamo', 'Hikurangi', 'Portland']
                    ],
                    [
                        'name' => 'Far North',
                        'cities' => ['Kaitaia', 'Kerikeri', 'Paihia', 'Russell']
                    ],
                    [
                        'name' => 'Kaipara',
                        'cities' => ['Dargaville', 'Helensville', 'Wellsford', 'Maungaturoto']
                    ],
                ]
            ],
            // Major Indian States with key cities
            [
                'state' => ['name' => 'Maharashtra', 'code' => 'MH'],
                'districts' => [
                    [
                        'name' => 'Mumbai',
                        'cities' => ['Mumbai', 'Navi Mumbai', 'Thane', 'Kalyan', 'Dombivli']
                    ],
                    [
                        'name' => 'Pune',
                        'cities' => ['Pune', 'Pimpri-Chinchwad', 'Lonavala', 'Talegaon']
                    ],
                    [
                        'name' => 'Nagpur',
                        'cities' => ['Nagpur', 'Kamptee', 'Ramtek']
                    ],
                    [
                        'name' => 'Nashik',
                        'cities' => ['Nashik', 'Malegaon', 'Sinnar']
                    ],
                ]
            ],
            [
                'state' => ['name' => 'Delhi', 'code' => 'DL'],
                'districts' => [
                    [
                        'name' => 'Central Delhi',
                        'cities' => ['Connaught Place', 'Karol Bagh', 'Paharganj']
                    ],
                    [
                        'name' => 'South Delhi',
                        'cities' => ['Hauz Khas', 'Saket', 'Greater Kailash', 'Vasant Kunj']
                    ],
                    [
                        'name' => 'North Delhi',
                        'cities' => ['Civil Lines', 'Model Town', 'Rohini']
                    ],
                    [
                        'name' => 'East Delhi',
                        'cities' => ['Mayur Vihar', 'Preet Vihar', 'Laxmi Nagar']
                    ],
                    [
                        'name' => 'West Delhi',
                        'cities' => ['Janakpuri', 'Rajouri Garden', 'Dwarka']
                    ],
                ]
            ],
            [
                'state' => ['name' => 'Karnataka', 'code' => 'KA'],
                'districts' => [
                    [
                        'name' => 'Bangalore Urban',
                        'cities' => ['Bangalore', 'Yelahanka', 'Whitefield', 'Electronic City']
                    ],
                    [
                        'name' => 'Mysore',
                        'cities' => ['Mysore', 'Mandya', 'Srirangapatna']
                    ],
                    [
                        'name' => 'Mangalore',
                        'cities' => ['Mangalore', 'Udupi', 'Manipal']
                    ],
                ]
            ],
            [
                'state' => ['name' => 'Tamil Nadu', 'code' => 'TN'],
                'districts' => [
                    [
                        'name' => 'Chennai',
                        'cities' => ['Chennai', 'Tambaram', 'Avadi', 'Ambattur']
                    ],
                    [
                        'name' => 'Coimbatore',
                        'cities' => ['Coimbatore', 'Tiruppur', 'Pollachi']
                    ],
                    [
                        'name' => 'Madurai',
                        'cities' => ['Madurai', 'Dindigul', 'Theni']
                    ],
                ]
            ],
            [
                'state' => ['name' => 'West Bengal', 'code' => 'WB'],
                'districts' => [
                    [
                        'name' => 'Kolkata',
                        'cities' => ['Kolkata', 'Howrah', 'Salt Lake', 'New Town']
                    ],
                    [
                        'name' => 'North 24 Parganas',
                        'cities' => ['Barasat', 'Barrackpore', 'Dum Dum']
                    ],
                    [
                        'name' => 'South 24 Parganas',
                        'cities' => ['Baruipur', 'Diamond Harbour', 'Sonarpur']
                    ],
                ]
            ],
            [
                'state' => ['name' => 'Gujarat', 'code' => 'GJ'],
                'districts' => [
                    [
                        'name' => 'Ahmedabad',
                        'cities' => ['Ahmedabad', 'Gandhinagar', 'Sanand']
                    ],
                    [
                        'name' => 'Surat',
                        'cities' => ['Surat', 'Navsari', 'Valsad']
                    ],
                    [
                        'name' => 'Vadodara',
                        'cities' => ['Vadodara', 'Anand', 'Bharuch']
                    ],
                ]
            ],
            [
                'state' => ['name' => 'Rajasthan', 'code' => 'RJ'],
                'districts' => [
                    [
                        'name' => 'Jaipur',
                        'cities' => ['Jaipur', 'Ajmer', 'Kishangarh']
                    ],
                    [
                        'name' => 'Jodhpur',
                        'cities' => ['Jodhpur', 'Pali', 'Barmer']
                    ],
                    [
                        'name' => 'Udaipur',
                        'cities' => ['Udaipur', 'Chittorgarh', 'Rajsamand']
                    ],
                ]
            ],
            [
                'state' => ['name' => 'Uttar Pradesh', 'code' => 'UP'],
                'districts' => [
                    [
                        'name' => 'Lucknow',
                        'cities' => ['Lucknow', 'Kanpur', 'Unnao']
                    ],
                    [
                        'name' => 'Gautam Buddha Nagar',
                        'cities' => ['Noida', 'Greater Noida', 'Dadri']
                    ],
                    [
                        'name' => 'Ghaziabad',
                        'cities' => ['Ghaziabad', 'Meerut', 'Hapur']
                    ],
                    [
                        'name' => 'Agra',
                        'cities' => ['Agra', 'Mathura', 'Firozabad']
                    ],
                ]
            ],
            [
                'state' => ['name' => 'Telangana', 'code' => 'TG'],
                'districts' => [
                    [
                        'name' => 'Hyderabad',
                        'cities' => ['Hyderabad', 'Secunderabad', 'Cyberabad']
                    ],
                    [
                        'name' => 'Warangal',
                        'cities' => ['Warangal', 'Hanamkonda', 'Kazipet']
                    ],
                ]
            ],
            [
                'state' => ['name' => 'Andhra Pradesh', 'code' => 'AP'],
                'districts' => [
                    [
                        'name' => 'Visakhapatnam',
                        'cities' => ['Visakhapatnam', 'Vizianagaram', 'Anakapalli']
                    ],
                    [
                        'name' => 'Vijayawada',
                        'cities' => ['Vijayawada', 'Guntur', 'Tenali']
                    ],
                ]
            ],
            [
                'state' => ['name' => 'Kerala', 'code' => 'KL'],
                'districts' => [
                    [
                        'name' => 'Thiruvananthapuram',
                        'cities' => ['Thiruvananthapuram', 'Kollam', 'Attingal']
                    ],
                    [
                        'name' => 'Ernakulam',
                        'cities' => ['Kochi', 'Ernakulam', 'Aluva']
                    ],
                    [
                        'name' => 'Kozhikode',
                        'cities' => ['Kozhikode', 'Malappuram', 'Kannur']
                    ],
                ]
            ],
            [
                'state' => ['name' => 'Punjab', 'code' => 'PB'],
                'districts' => [
                    [
                        'name' => 'Ludhiana',
                        'cities' => ['Ludhiana', 'Jalandhar', 'Phagwara']
                    ],
                    [
                        'name' => 'Amritsar',
                        'cities' => ['Amritsar', 'Tarn Taran', 'Ajnala']
                    ],
                ]
            ],
            [
                'state' => ['name' => 'Haryana', 'code' => 'HR'],
                'districts' => [
                    [
                        'name' => 'Gurugram',
                        'cities' => ['Gurugram', 'Faridabad', 'Manesar']
                    ],
                    [
                        'name' => 'Panchkula',
                        'cities' => ['Panchkula', 'Ambala', 'Chandigarh']
                    ],
                ]
            ],
        ];

        foreach ($geography as $stateData) {
            $state = State::create($stateData['state']);

            foreach ($stateData['districts'] as $districtData) {
                $district = $state->districts()->create([
                    'name' => $districtData['name'],
                    'is_active' => true,
                ]);

                foreach ($districtData['cities'] as $cityName) {
                    $district->cities()->create([
                        'name' => $cityName,
                        'is_active' => true,
                    ]);
                }
            }
        }
    }
}
