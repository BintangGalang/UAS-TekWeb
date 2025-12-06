<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Event;
use App\Models\TicketType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Create Users
        User::create([
            'name' => 'Admin TiketLoka',
            'email' => 'admin@tiketloka.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        User::create([
            'name' => 'User Demo',
            'email' => 'user@tiketloka.com',
            'password' => Hash::make('password123'),
            'role' => 'user',
        ]);

        // Create Events
        $events = [
            [
                'name' => 'Taman Safari Indonesia',
                'description' => 'Taman Safari Indonesia adalah tempat wisata keluarga yang memadukan konsep kebun binatang dan hiburan. Nikmati pengalaman melihat satwa liar dari dekat sambil berkendara.',
                'location' => 'Bogor, Jawa Barat',
                'banner_image' => '/images/events/taman-safari.jpg',
                'slug_seo' => 'taman-safari-indonesia',
                'category' => 'Wisata Alam',
                'rating' => 4.8,
                'review_count' => 1250,
            ],
            [
                'name' => 'Trans Studio Bandung',
                'description' => 'Trans Studio Bandung adalah theme park indoor terbesar di Indonesia dengan berbagai wahana seru dan pertunjukan menarik untuk seluruh keluarga.',
                'location' => 'Bandung, Jawa Barat',
                'banner_image' => '/images/events/trans-studio.jpg',
                'slug_seo' => 'trans-studio-bandung',
                'category' => 'Theme Park',
                'rating' => 4.6,
                'review_count' => 980,
            ],
            [
                'name' => 'Ancol Dreamland',
                'description' => 'Taman impian Jaya Ancol menawarkan berbagai wahana rekreasi pantai, Dufan, Sea World, dan berbagai hiburan lainnya di tepi pantai Jakarta.',
                'location' => 'Jakarta Utara',
                'banner_image' => '/images/events/ancol.jpg',
                'slug_seo' => 'ancol-dreamland',
                'category' => 'Theme Park',
                'rating' => 4.5,
                'review_count' => 2100,
            ],
            [
                'name' => 'Kebun Raya Bogor',
                'description' => 'Kebun Raya Bogor adalah kebun botani tertua di Asia Tenggara dengan koleksi tanaman dari berbagai penjuru dunia. Tempat ideal untuk belajar dan rekreasi.',
                'location' => 'Bogor, Jawa Barat',
                'banner_image' => '/images/events/kebun-raya.jpg',
                'slug_seo' => 'kebun-raya-bogor',
                'category' => 'Wisata Alam',
                'rating' => 4.7,
                'review_count' => 850,
            ],
            [
                'name' => 'Museum Nasional Indonesia',
                'description' => 'Museum Nasional Indonesia atau Museum Gajah menyimpan koleksi benda bersejarah dan arkeologi terlengkap di Indonesia.',
                'location' => 'Jakarta Pusat',
                'banner_image' => '/images/events/museum-nasional.jpg',
                'slug_seo' => 'museum-nasional-indonesia',
                'category' => 'Museum',
                'rating' => 4.4,
                'review_count' => 620,
            ],
        ];

        foreach ($events as $eventData) {
            $event = Event::create($eventData);

            // Create ticket types for next 30 days
            $startDate = Carbon::today();
            $endDate = Carbon::today()->addDays(30);

            while ($startDate <= $endDate) {
                $isWeekend = $startDate->isWeekend();
                $priceMultiplier = $isWeekend ? 1.2 : 1;

                // Adult ticket
                TicketType::create([
                    'event_id' => $event->id,
                    'name' => 'Dewasa',
                    'price' => round(75000 * $priceMultiplier),
                    'quota' => rand(50, 100),
                    'available_date' => $startDate->format('Y-m-d'),
                ]);

                // Child ticket
                TicketType::create([
                    'event_id' => $event->id,
                    'name' => 'Anak-anak',
                    'price' => round(50000 * $priceMultiplier),
                    'quota' => rand(30, 60),
                    'available_date' => $startDate->format('Y-m-d'),
                ]);

                // Senior ticket
                TicketType::create([
                    'event_id' => $event->id,
                    'name' => 'Lansia',
                    'price' => round(40000 * $priceMultiplier),
                    'quota' => rand(20, 40),
                    'available_date' => $startDate->format('Y-m-d'),
                ]);

                $startDate->addDay();
            }
        }

        $this->command->info('Database seeded successfully!');
        $this->command->info('Admin: admin@tiketloka.com / password123');
        $this->command->info('User: user@tiketloka.com / password123');
    }
}
