<?php

namespace Database\Seeders;

use App\Models\ContactChannel;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ContactChannelSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $channels = [
            [
                'label'      => 'Email Support',
                'value'      => 'Support@vesta.com',
                'icon'       => 'icons/email.svg',
                'action_url'        => 'mailto:Support@vesta.com',
                'sort_order' => 1,
                'is_active'  => true,
            ],
            [
                'label'      => 'Live Chat',
                'value'      => 'Available 8AM - 6PM (Mon-Fri)',
                'icon'       => 'icons/chat.svg',
                'action_url'        => 'https://vesta.com/live-chat',
                'sort_order' => 2,
                'is_active'  => true,
            ],
            [
                'label'      => 'Phone Support',
                'value'      => '+1(555) 123-4567',
                'icon'       => 'icons/phone.svg',
                'action_url'        => 'tel:+15551234567',
                'sort_order' => 3,
                'is_active'  => true,
            ],
            [
                'label'      => null,
                'value'      => 'We typically respond within 24 hours',
                'icon'       => 'icons/clock.svg',
                'action_url'        => null,
                'sort_order' => 4,
                'is_active'  => true,
            ],
        ];

        foreach ($channels as $channel) {
            ContactChannel::updateOrCreate(
                ['value' => $channel['value']],
                $channel
            );
        }
    }
}