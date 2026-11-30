<?php

namespace Database\Seeders;

use App\Models\PickupMoment;
use Illuminate\Database\Seeder;
use Carbon\Carbon;
use App\Observers\PickupMomentObserver;

class PickupMomentSeeder extends Seeder
{
    /**
     * Saturdays skipped because of the construction holiday (bouwvak, region Noord) or Christmas.
     */
    private const SKIPPED_DATES = [
        '2027-07-24',
        '2027-08-07',
        '2027-12-25',
        '2028-07-22',
        '2028-08-05',
        '2028-08-19',
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $observer = app(PickupMomentObserver::class);

        // Start from Saturday, January 9, 2027, every two weeks through 2028
        $currentDate = Carbon::create(2027, 1, 9);
        $endDate = Carbon::create(2028, 12, 31);

        while ($currentDate->lte($endDate)) {
            if (! in_array($currentDate->toDateString(), self::SKIPPED_DATES, true)) {
                $pickupMoment = PickupMoment::firstOrCreate([
                    'date' => $currentDate->toDateString()
                ], [
                    'active' => true,
                ]);

                $observer->created($pickupMoment);
            }

            $currentDate->addDays(14);
        }
    }
}
