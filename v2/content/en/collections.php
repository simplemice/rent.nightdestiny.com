<?php

use Rent\Facts;

/* Car collection landing pages (/cars/{key}/). Unique intro + FAQ each; numbers from $F. */
return function (Facts $F): array {
    return [
        'sedan' => [
            'title' => 'Cheap Car Rental Phuket — Economy Sedans from '.$F->from('sedan').'/day | Nightdestiny',
            'description' => 'Economy and mid-size sedans for rent in Phuket from '.$F->from('sedan').' per day: Toyota Yaris Ativ, Vios, Honda City, Mazda 2, Corolla Altis, Camry. Automatic, insurance included, airport delivery.',
            'h1' => 'Economy & sedan car rental in Phuket',
            'intro' => '<p>Sedans are the most affordable way to get around Phuket: from '.$F->from('sedan').' per day in the current season, with a deposit from '.$F->depositMin('sedan').'. Compact models such as the '.$F->car(1).' and '.$F->car(2).' are easy to park in busy beach areas, while the '.$F->car(7).' offers more space for longer trips.</p><p>Looking for more room? Compare our '.$F->link('/cars/crossover/', 'crossovers').' or '.$F->link('/cars/family/', '7-seat cars').'.</p>',
            'faq' => [
                ['q' => 'Which is the cheapest car to rent?', 'a' => 'Currently the cheapest daily rate is '.$F->from('sedan').' per day for an economy sedan. The total depends on the season, the number of days, delivery and extras.'],
                ['q' => 'Are economy cars suitable for Phuket’s hills?', 'a' => 'Yes for normal driving with luggage. For steep roads with a full car, a larger engine (Camry, Corolla Altis or an SUV) is more comfortable.'],
            ],
        ],
        'crossover' => [
            'title' => 'Crossover Rental Phuket — Toyota Corolla Cross, MG ZS, BMW X1 | Nightdestiny',
            'description' => 'Rent a crossover in Phuket from '.$F->from('crossover').' per day: Toyota Corolla Cross, MG ZS and BMW X1. Higher seating, automatic, insurance and unlimited mileage included.',
            'h1' => 'Crossover rental in Phuket',
            'intro' => '<p>Crossovers combine sedan-like running costs with a higher seating position and more luggage space — a comfortable choice for couples and small families. Prices start from '.$F->from('crossover').' per day; the '.$F->car(18).' is the premium option.</p><p>Need 7 seats? See '.$F->link('/cars/family/', 'family cars').'. Want a real SUV? See '.$F->link('/cars/suv/', 'SUVs').'.</p>',
            'faq' => [
                ['q' => 'What is the difference between a crossover and an SUV?', 'a' => 'Our crossovers seat 5 and are lighter and more economical. Our SUVs (Fortuner, Everest, Pajero) are larger, diesel and most of them seat 7.'],
            ],
        ],
        'suv' => [
            'title' => 'SUV Rental Phuket — Toyota Fortuner, Ford Everest, BMW X5 | Nightdestiny',
            'description' => 'Rent an SUV in Phuket from '.$F->from('suv').' per day: Toyota Fortuner, Ford Everest, Mitsubishi Pajero and BMW X5. Diesel, 7 seats on most models, insurance included, delivery across the island.',
            'h1' => 'SUV rental in Phuket',
            'intro' => '<p>A full-size SUV is the most comfortable car for Phuket’s hilly roads and for groups with luggage. The '.$F->car(10).', '.$F->car(15).' and '.$F->car(16).' are diesel and seat 7; the '.$F->car(19).' is our premium SUV. Prices start from '.$F->from('suv').' per day, with a deposit of '.$F->depositMin('suv').'–'.$F->depositMax('suv').'.</p><p>Travelling with children? Add a child seat to the request, and compare all '.$F->link('/cars/family/', '7-seat cars').'.</p>',
            'faq' => [
                ['q' => 'Do I need an SUV in Phuket?', 'a' => 'Not for main roads — every car in our fleet handles them. An SUV is worth it for groups of 5–7, a lot of luggage or frequent trips on steep roads.'],
                ['q' => 'What fuel do the SUVs use?', 'a' => 'The Toyota Fortuner, Ford Everest, Mitsubishi Pajero and BMW X5 use diesel.'],
            ],
        ],
        'pickup' => [
            'title' => 'Pickup Truck Rental Phuket — Ford Ranger | Nightdestiny',
            'description' => 'Rent a Ford Ranger pickup in Phuket from '.$F->from('pickup').' per day: diesel, automatic, insurance and unlimited mileage included, delivery to the airport and across the island.',
            'h1' => 'Pickup truck rental in Phuket',
            'intro' => '<p>The '.$F->car(14).' is a robust diesel pickup for surfboards, diving gear or anything that does not fit in a boot. From '.$F->from('pickup').' per day. For passengers rather than cargo, a '.$F->link('/cars/suv/', '7-seat SUV').' is usually more practical.</p>',
            'faq' => [
                ['q' => 'How many people fit in the Ford Ranger?', 'a' => 'The Ranger seats 5. Passengers must not ride in the cargo bed.'],
            ],
        ],
        'minivan' => [
            'title' => 'Minivan Rental Phuket — Hyundai H1 VIP, Veloz, Xpander | Nightdestiny',
            'description' => 'Rent a minivan in Phuket from '.$F->from('minivan').' per day: Toyota Veloz, Mitsubishi Xpander and the spacious Hyundai H1 VIP. 7 seats, automatic, airport delivery.',
            'h1' => 'Minivan rental in Phuket',
            'intro' => '<p>Minivans are built around passenger space: the '.$F->car(8).' and '.$F->car(17).' are compact 7-seaters that are easy to drive and park, while the '.$F->car(13).' is a large van for families or groups with lots of luggage. Prices from '.$F->from('minivan').' per day.</p><p>All 7-seat options, including SUVs, are on the '.$F->link('/cars/family/', 'family cars page').'.</p>',
            'faq' => [
                ['q' => 'Which minivan has the most space?', 'a' => 'The Hyundai H1 VIP is our largest van. The Veloz and Xpander are smaller 7-seaters.'],
            ],
        ],
        'family' => [
            'title' => '7 Seater Car Rental Phuket — Family Cars & Vans | Nightdestiny',
            'description' => 'All 7-seat rental cars in Phuket from '.$F->from('family').' per day: Toyota Veloz, Mitsubishi Xpander, Hyundai H1, Toyota Fortuner, Ford Everest, Mitsubishi Pajero. Child seat available.',
            'h1' => '7-seater & family car rental in Phuket',
            'intro' => '<p>For families and groups we have '.$F->count('family').' cars with 7 seats — compact minivans, a large van and diesel SUVs. Prices start from '.$F->from('family').' per day. A child seat can be added to any rental for '.$F->chair().' per day.</p><p>Tip: with all 7 seats in use, luggage space is limited — for 6–7 people with suitcases, the '.$F->car(13).' is the roomiest choice.</p>',
            'faq' => [
                ['q' => 'Can I get a child seat?', 'a' => 'Yes, a child seat costs '.$F->chair().' per day. Select it in the booking form.'],
                ['q' => 'Which 7-seater is the cheapest?', 'a' => 'Currently from '.$F->from('family').' per day. The daily price depends on the season; set your dates to compare.'],
            ],
        ],
        'premium' => [
            'title' => 'Luxury Car Rental Phuket — BMW X5, X1, 320 GT, Mercedes CLA | Nightdestiny',
            'description' => 'Premium car rental in Phuket: BMW X5, BMW X1, BMW 320 GT and Mercedes-Benz CLA from '.$F->from('premium').' per day. Insurance included, delivery to the airport, hotel areas and villas.',
            'h1' => 'Premium & luxury car rental in Phuket',
            'intro' => '<p>Our premium fleet: the '.$F->car(19).', '.$F->car(18).', '.$F->car(20).' and '.$F->car(21).'. Prices start from '.$F->from('premium').' per day; premium cars have a higher refundable deposit of '.$F->depositMin('premium').'–'.$F->depositMax('premium').'.</p><p>Extended insurance is recommended for premium cars — see '.$F->link('/guides/car-rental-insurance-and-deposit/', 'insurance and deposit').'.</p>',
            'faq' => [
                ['q' => 'What deposit is required for a premium car?', 'a' => 'From '.$F->depositMin('premium').' to '.$F->depositMax('premium').' depending on the model. The deposit is refundable.'],
            ],
        ],
    ];
};
