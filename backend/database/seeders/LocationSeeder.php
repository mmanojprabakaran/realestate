<?php

namespace Database\Seeders;

use App\Models\Location;
use Illuminate\Database\Seeder;

/** Seeds India > states, with Tamil Nadu districts and principal towns. Extend from Master Settings > Locations. */
class LocationSeeder extends Seeder
{
    private const TAMIL_NADU = [
        'Chennai' => ['Chennai' => ['Anna Nagar', 'T. Nagar', 'Adyar', 'Velachery', 'OMR', 'Porur', 'Tambaram', 'Ambattur']],
        'Chengalpattu' => ['Chengalpattu' => [], 'Guduvanchery' => [], 'Maraimalai Nagar' => [], 'Kelambakkam' => []],
        'Kancheepuram' => ['Kancheepuram' => [], 'Sriperumbudur' => [], 'Oragadam' => []],
        'Tiruvallur' => ['Tiruvallur' => [], 'Avadi' => [], 'Ponneri' => [], 'Poonamallee' => []],
        'Coimbatore' => ['Coimbatore' => ['Saravanampatti', 'Peelamedu', 'RS Puram', 'Gandhipuram', 'Vadavalli', 'Singanallur'], 'Pollachi' => [], 'Mettupalayam' => []],
        'Tiruppur' => ['Tiruppur' => ['Avinashi Road', 'Palladam Road', 'Kangeyam Road'], 'Avinashi' => [], 'Palladam' => [], 'Udumalpet' => [], 'Dharapuram' => []],
        'Erode' => ['Erode' => [], 'Gobichettipalayam' => [], 'Perundurai' => [], 'Bhavani' => []],
        'Salem' => ['Salem' => [], 'Attur' => [], 'Mettur' => []],
        'Namakkal' => ['Namakkal' => [], 'Tiruchengode' => [], 'Rasipuram' => []],
        'Madurai' => ['Madurai' => ['Anna Nagar', 'KK Nagar', 'Thiruparankundram'], 'Melur' => []],
        'Tiruchirappalli' => ['Tiruchirappalli' => ['Srirangam', 'Thillai Nagar', 'KK Nagar'], 'Manapparai' => []],
        'Thanjavur' => ['Thanjavur' => [], 'Kumbakonam' => [], 'Pattukkottai' => []],
        'Tirunelveli' => ['Tirunelveli' => [], 'Palayamkottai' => []],
        'Thoothukudi' => ['Thoothukudi' => [], 'Kovilpatti' => []],
        'Kanniyakumari' => ['Nagercoil' => [], 'Marthandam' => []],
        'Vellore' => ['Vellore' => [], 'Katpadi' => []],
        'Krishnagiri' => ['Krishnagiri' => [], 'Hosur' => []],
        'Dharmapuri' => ['Dharmapuri' => []],
        'Dindigul' => ['Dindigul' => [], 'Palani' => [], 'Kodaikanal' => []],
        'Karur' => ['Karur' => []],
        'The Nilgiris' => ['Ooty' => [], 'Coonoor' => []],
        'Cuddalore' => ['Cuddalore' => [], 'Chidambaram' => []],
        'Villupuram' => ['Villupuram' => [], 'Tindivanam' => []],
        'Tiruvannamalai' => ['Tiruvannamalai' => []],
        'Virudhunagar' => ['Virudhunagar' => [], 'Sivakasi' => [], 'Rajapalayam' => []],
        'Theni' => ['Theni' => []],
        'Pudukkottai' => ['Pudukkottai' => []],
        'Sivaganga' => ['Sivaganga' => [], 'Karaikudi' => []],
        'Ramanathapuram' => ['Ramanathapuram' => []],
        'Nagapattinam' => ['Nagapattinam' => []],
        'Tiruvarur' => ['Tiruvarur' => []],
        'Ariyalur' => ['Ariyalur' => []],
        'Perambalur' => ['Perambalur' => []],
        'Kallakurichi' => ['Kallakurichi' => []],
        'Ranipet' => ['Ranipet' => [], 'Arakkonam' => []],
        'Tirupathur' => ['Tirupathur' => [], 'Vaniyambadi' => []],
        'Tenkasi' => ['Tenkasi' => []],
        'Mayiladuthurai' => ['Mayiladuthurai' => []],
    ];

    private const POPULAR_CITIES = ['Chennai', 'Coimbatore', 'Tiruppur', 'Madurai', 'Tiruchirappalli', 'Salem', 'Erode', 'Hosur'];

    private const OTHER_STATES = ['Kerala' => 'KL', 'Karnataka' => 'KA', 'Andhra Pradesh' => 'AP', 'Telangana' => 'TS', 'Puducherry' => 'PY'];

    public function run(): void
    {
        $india = Location::firstOrCreate(['parent_id' => null, 'type' => Location::COUNTRY, 'name' => 'India'], ['code' => 'IN']);
        $tn = Location::firstOrCreate(['parent_id' => $india->id, 'type' => Location::STATE, 'name' => 'Tamil Nadu'], ['code' => 'TN']);

        $sort = 0;
        foreach (self::OTHER_STATES as $name => $code) {
            Location::firstOrCreate(['parent_id' => $india->id, 'type' => Location::STATE, 'name' => $name], ['code' => $code, 'sort_order' => ++$sort]);
        }

        foreach (self::TAMIL_NADU as $districtName => $cities) {
            $district = Location::firstOrCreate(['parent_id' => $tn->id, 'type' => Location::DISTRICT, 'name' => $districtName]);
            foreach ($cities as $cityName => $localities) {
                $city = Location::firstOrCreate(
                    ['parent_id' => $district->id, 'type' => Location::CITY, 'name' => $cityName],
                    ['is_popular' => in_array($cityName, self::POPULAR_CITIES, true)]
                );
                foreach ($localities as $locality) {
                    Location::firstOrCreate(['parent_id' => $city->id, 'type' => Location::LOCALITY, 'name' => $locality]);
                }
            }
        }
    }
}
