<?php

namespace Database\Seeders;

use App\Models\Division;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds all 8 divisions and 64 districts of Bangladesh.
 * Idempotent: safe to run repeatedly (updateOrCreate on natural keys).
 */
class BangladeshLocationSeeder extends Seeder
{
    public function run(): void
    {
        $divisions = [
            ['name' => 'Barishal', 'bn_name' => 'বরিশাল', 'districts' => [
                ['Barguna', 'বরগুনা'], ['Barishal', 'বরিশাল'], ['Bhola', 'ভোলা'],
                ['Jhalokati', 'ঝালকাঠি'], ['Patuakhali', 'পটুয়াখালী'], ['Pirojpur', 'পিরোজপুর'],
            ]],
            ['name' => 'Chattogram', 'bn_name' => 'চট্টগ্রাম', 'districts' => [
                ['Bandarban', 'বান্দরবান'], ['Brahmanbaria', 'ব্রাহ্মণবাড়িয়া'], ['Chandpur', 'চাঁদপুর'],
                ['Chattogram', 'চট্টগ্রাম'], ['Cumilla', 'কুমিল্লা'], ["Cox's Bazar", 'কক্সবাজার'],
                ['Feni', 'ফেনী'], ['Khagrachhari', 'খাগড়াছড়ি'], ['Lakshmipur', 'লক্ষ্মীপুর'],
                ['Noakhali', 'নোয়াখালী'], ['Rangamati', 'রাঙ্গামাটি'],
            ]],
            ['name' => 'Dhaka', 'bn_name' => 'ঢাকা', 'districts' => [
                ['Dhaka', 'ঢাকা'], ['Faridpur', 'ফরিদপুর'], ['Gazipur', 'গাজীপুর'],
                ['Gopalganj', 'গোপালগঞ্জ'], ['Kishoreganj', 'কিশোরগঞ্জ'], ['Madaripur', 'মাদারীপুর'],
                ['Manikganj', 'মানিকগঞ্জ'], ['Munshiganj', 'মুন্সিগঞ্জ'], ['Narayanganj', 'নারায়ণগঞ্জ'],
                ['Narsingdi', 'নরসিংদী'], ['Rajbari', 'রাজবাড়ী'], ['Shariatpur', 'শরীয়তপুর'],
                ['Tangail', 'টাঙ্গাইল'],
            ]],
            ['name' => 'Khulna', 'bn_name' => 'খুলনা', 'districts' => [
                ['Bagerhat', 'বাগেরহাট'], ['Chuadanga', 'চুয়াডাঙ্গা'], ['Jashore', 'যশোর'],
                ['Jhenaidah', 'ঝিনাইদহ'], ['Khulna', 'খুলনা'], ['Kushtia', 'কুষ্টিয়া'],
                ['Magura', 'মাগুরা'], ['Meherpur', 'মেহেরপুর'], ['Narail', 'নড়াইল'],
                ['Satkhira', 'সাতক্ষীরা'],
            ]],
            ['name' => 'Mymensingh', 'bn_name' => 'ময়মনসিংহ', 'districts' => [
                ['Jamalpur', 'জামালপুর'], ['Mymensingh', 'ময়মনসিংহ'], ['Netrokona', 'নেত্রকোণা'],
                ['Sherpur', 'শেরপুর'],
            ]],
            ['name' => 'Rajshahi', 'bn_name' => 'রাজশাহী', 'districts' => [
                ['Bogura', 'বগুড়া'], ['Chapainawabganj', 'চাঁপাইনবাবগঞ্জ'], ['Joypurhat', 'জয়পুরহাট'],
                ['Naogaon', 'নওগাঁ'], ['Natore', 'নাটোর'], ['Pabna', 'পাবনা'],
                ['Rajshahi', 'রাজশাহী'], ['Sirajganj', 'সিরাজগঞ্জ'],
            ]],
            ['name' => 'Rangpur', 'bn_name' => 'রংপুর', 'districts' => [
                ['Dinajpur', 'দিনাজপুর'], ['Gaibandha', 'গাইবান্ধা'], ['Kurigram', 'কুড়িগ্রাম'],
                ['Lalmonirhat', 'লালমনিরহাট'], ['Nilphamari', 'নীলফামারী'], ['Panchagarh', 'পঞ্চগড়'],
                ['Rangpur', 'রংপুর'], ['Thakurgaon', 'ঠাকুরগাঁও'],
            ]],
            ['name' => 'Sylhet', 'bn_name' => 'সিলেট', 'districts' => [
                ['Habiganj', 'হবিগঞ্জ'], ['Moulvibazar', 'মৌলভীবাজার'], ['Sunamganj', 'সুনামগঞ্জ'],
                ['Sylhet', 'সিলেট'],
            ]],
        ];

        DB::transaction(function () use ($divisions) {
            foreach ($divisions as $dIndex => $division) {
                $divisionModel = Division::updateOrCreate(
                    ['name' => $division['name']],
                    ['bn_name' => $division['bn_name'], 'sort_order' => $dIndex + 1]
                );

                foreach ($division['districts'] as $sIndex => [$name, $bnName]) {
                    $divisionModel->districts()->updateOrCreate(
                        ['name' => $name],
                        ['bn_name' => $bnName, 'sort_order' => $sIndex + 1]
                    );
                }
            }
        });
    }
}
