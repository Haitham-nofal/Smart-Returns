<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        // 1. زرع الـ 20 عميلاً الأساسيين المطلوبين لجداول الاستبدال والإرجاع والاختبارات
        $customers = [
            [
                'id'         => 12001,
                'name'       => 'Yara Mosaad',
                'email'      => 'Yara.Mosaad@gmail.com',
                'phone'      => '+201012345671',
                'avatar_url' => 'https://images.unsplash.com/photo-1438761681033-6461ffad8d80?auto=format&fit=crop&w=150&q=80',
            ],
            [
                'id'         => 12002,
                'name'       => 'Mayar Ahmed',
                'email'      => 'Mayar.Ahmed@gmail.com',
                'phone'      => '+201012345672',
                'avatar_url' => 'https://images.unsplash.com/photo-1580489944761-15a19d654956?auto=format&fit=crop&w=150&q=80',
            ],
            [
                'id'         => 12003,
                'name'       => 'Maya Sayed',
                'email'      => 'Maya.Sayed@gmail.com',
                'phone'      => '+201012345673',
                'avatar_url' => 'https://images.unsplash.com/photo-1544005313-94ddf0286df2?auto=format&fit=crop&w=150&q=80',
            ],
            [
                'id'         => 12004,
                'name'       => 'Omar Hassan',
                'email'      => 'Omar.Hassan@gmail.com',
                'phone'      => '+201012345674',
                'avatar_url' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&w=150&q=80',
            ],
            [
                'id'         => 12005,
                'name'       => 'Sara Mohammed',
                'email'      => 'Sara.Mohamed@gmail.com',
                'phone'      => '+201012345675',
                'avatar_url' => 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?auto=format&fit=crop&w=150&q=80',
            ],
            [
                'id'         => 12006,
                'name'       => 'Ahmed Saad',
                'email'      => 'Ahmed.Saad@gmail.com',
                'phone'      => '+201012345676',
                'avatar_url' => 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?auto=format&fit=crop&w=150&q=80',
            ],
            [
                'id'         => 12007,
                'name'       => 'Karim Tarek',
                'email'      => 'Karim.Tarek@gmail.com',
                'phone'      => '+201012345677',
                'avatar_url' => 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&w=150&q=80',
            ],
            [
                'id'         => 12008,
                'name'       => 'Nourhan Ali',
                'email'      => 'Nourhan.Ali@gmail.com',
                'phone'      => '+201012345678',
                'avatar_url' => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=150&q=80',
            ],
            [
                'id'         => 12009,
                'name'       => 'Amir Haitham',
                'email'      => 'Amir.Haitham@gmail.com',
                'phone'      => '+201012345679',
                'avatar_url' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&w=150&q=80',
            ],
            [
                'id'         => 12010,
                'name'       => 'Mariem Adel',
                'email'      => 'Mariem.Adel@gmail.com',
                'phone'      => '+201012345680',
                'avatar_url' => 'https://images.unsplash.com/photo-1544005313-94ddf0286df2?auto=format&fit=crop&w=150&q=80',
            ],
            [
                'id'         => 12011,
                'name'       => 'Omnia Alaa',
                'email'      => 'Omnia.Alaa@gmail.com',
                'phone'      => '+201012345681',
                'avatar_url' => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=150&q=80',
            ],
            [
                'id'         => 12012,
                'name'       => 'Hassan Mostafa',
                'email'      => 'Hassan.Mostafa@gmail.com',
                'phone'      => '+201012345682',
                'avatar_url' => 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&w=150&q=80',
            ],
            [
                'id'         => 12013,
                'name'       => 'Dina Mahmoud',
                'email'      => 'Dina.Mahmoud@gmail.com',
                'phone'      => '+201012345683',
                'avatar_url' => 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?auto=format&fit=crop&w=150&q=80',
            ],
            [
                'id'         => 12014,
                'name'       => 'Tarek Ezzat',
                'email'      => 'Tarek.Ezzat@gmail.com',
                'phone'      => '+201012345684',
                'avatar_url' => 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?auto=format&fit=crop&w=150&q=80',
            ],
            [
                'id'         => 12015,
                'name'       => 'Salma Khaled',
                'email'      => 'Salma.Khaled@gmail.com',
                'phone'      => '+201012345685',
                'avatar_url' => 'https://images.unsplash.com/photo-1580489944761-15a19d654956?auto=format&fit=crop&w=150&q=80',
            ],
            [
                'id'         => 12016,
                'name'       => 'Ziad Yasser',
                'email'      => 'Ziad.Yasser@gmail.com',
                'phone'      => '+201012345686',
                'avatar_url' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&w=150&q=80',
            ],
            [
                'id'         => 12017,
                'name'       => 'Farah Nabil',
                'email'      => 'Farah.Nabil@gmail.com',
                'phone'      => '+201012345687',
                'avatar_url' => 'https://images.unsplash.com/photo-1438761681033-6461ffad8d80?auto=format&fit=crop&w=150&q=80',
            ],
            [
                'id'         => 12018,
                'name'       => 'Sherif Kamel',
                'email'      => 'Sherif.Kamel@gmail.com',
                'phone'      => '+201012345688',
                'avatar_url' => 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&w=150&q=80',
            ],
            [
                'id'         => 12019,
                'name'       => 'Reem Walid',
                'email'      => 'Reem.Walid@gmail.com',
                'phone'      => '+201012345689',
                'avatar_url' => 'https://images.unsplash.com/photo-1544005313-94ddf0286df2?auto=format&fit=crop&w=150&q=80',
            ],
            [
                'id'         => 12020,
                'name'       => 'Mohamed Fathy',
                'email'      => 'Mohamed.Fathy@gmail.com',
                'phone'      => '+201012345690',
                'avatar_url' => 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?auto=format&fit=crop&w=150&q=80',
            ],
        ];

        foreach ($customers as $data) {
            Customer::updateOrCreate(['id' => $data['id']], $data);
        }

        // 2. إكمال عدد العملاء حتى 50 عميلاً كما هو مطلوب في برانش main
        $existingCount = Customer::query()->count();
        $targetCount   = 50;

        if ($existingCount < $targetCount) {
            Customer::factory()
                ->count($targetCount - $existingCount)
                ->create();
        }
    }
}