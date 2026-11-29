<?php

use Rent\Facts;

/*
 * Location landing pages. Only areas with genuinely different, useful information get a page; the remaining delivery
 * areas are listed with their fees on the /locations/ hub (no doorway pages).
 * Drive times are rough estimates and are labelled as such. Fees come from data/regions.php via $F.
 */
return function (Facts $F): array {
    $u = '2026-11-30';
    $approx = '<p class="note">Driving times are approximate and depend heavily on traffic, weather and time of day.</p>';

    return [
        'phuket-airport' => [
            'name' => 'Phuket Airport',
            'regions' => [1, 3, 2],
            'collections' => ['sedan', 'family', 'suv'],
            'updated' => $u,
            'title' => 'Phuket Airport Car Rental (HKT) — Delivery '.$F->fee(1).' | Nightdestiny',
            'description' => 'Car rental at Phuket International Airport (HKT): the car is delivered to the airport for '.$F->fee(1).' each way. Automatic cars from '.$F->from().' per day, insurance included. Request online.',
            'h1' => 'Car rental at Phuket Airport (HKT)',
            'intro' => '<p>Phuket International Airport is in the north of the island, next to Mai Khao and Nai Thon beaches. We deliver your rental car to the airport and collect it there at the end of the trip — delivery or return at the airport costs <b>'.$F->fee(1).'</b> each way. The same fee applies to Mai Khao and Nai Thon.</p>',
            'sections' => [
                ['How airport handover works', '<ol><li>Send a request with your dates, car and “'.$F->region(1).'” as the pick-up location.</li><li>Add your <b>flight number</b> in the comment.</li><li>A manager confirms availability and agrees the exact meeting point and time with you.</li></ol><p>Our office answers daily '.$F->hours().'. If your flight lands outside these hours, mention it in the request — the manager will confirm what is possible.</p>'],
                ['Typical drives from the airport', '<ul><li>Bang Tao / Laguna: about 25–35 minutes</li><li>Phuket Town: about 40–50 minutes</li><li>Patong: about 50–60 minutes</li><li>Kata / Karon: about 60–75 minutes</li><li>Rawai / Nai Harn: about 60–80 minutes</li></ul>'.$approx],
                ['Returning the car at the airport', '<p>Plan to return the car with the same fuel level as at pick-up and leave time for the handover before check-in. You can also pick the car up at the airport and return it in another area (or the other way round) — the fee of each area applies.</p>'],
            ],
            'faq' => [
                ['q' => 'How much is car delivery to Phuket Airport?', 'a' => $F->fee(1).' for delivery and '.$F->fee(1).' for return at the airport.'],
                ['q' => 'Can I pick up at the airport and return in Patong?', 'a' => 'Yes. Pick-up at the airport costs '.$F->fee(1).' and return in Patong '.$F->fee(4).'. Switch on “Return to a different location” in the form.'],
                ['q' => 'What if my flight is delayed?', 'a' => 'Include your flight number in the request so the handover can be adjusted; contact us on WhatsApp if the delay is significant.'],
            ],
        ],

        'patong' => [
            'name' => 'Patong',
            'regions' => [4],
            'collections' => ['sedan', 'crossover', 'premium'],
            'updated' => $u,
            'title' => 'Car Rental Patong, Phuket — Delivery '.$F->fee(4).' | Nightdestiny',
            'description' => 'Rent a car in Patong with delivery for '.$F->fee(4).': automatic sedans, SUVs and premium cars from '.$F->from().' per day, insurance and unlimited mileage included.',
            'h1' => 'Car rental in Patong',
            'intro' => '<p>Patong is Phuket’s busiest beach town on the west coast. A car is handy here for day trips — to quieter beaches, the south of the island or Phuket Town — rather than for short hops inside Patong itself. Delivery or return in Patong costs <b>'.$F->fee(4).'</b> each way.</p>',
            'sections' => [
                ['Which car for Patong', '<p>Streets in central Patong are narrow and busy, so a compact sedan such as the '.$F->car(1).' or '.$F->car(4).' is the easiest to drive and park. Roads out of Patong climb steep hills on every side — with a full car, a bigger engine is more comfortable.</p>'],
                ['Driving and parking in Patong', '<ul><li>The main route inland crosses <b>Patong Hill</b>: steep and winding, take it slowly and use a low gear downhill.</li><li>Street parking in the centre is limited; hotel car parks and paid parking lots are the practical option.</li><li>In the evening the area around Bangla Road is crowded with pedestrians — plan routes around it.</li><li>Watch for motorbikes overtaking on both sides.</li></ul>'],
                ['Popular drives from Patong', '<p>Kata and Karon beaches and the Karon viewpoint to the south, Kamala and Surin to the north, and Phuket Old Town to the east. See also '.$F->link('/guides/driving-in-phuket/', 'driving in Phuket').'.</p>'],
            ],
            'faq' => [
                ['q' => 'How much is car delivery in Patong?', 'a' => $F->fee(4).' for delivery and '.$F->fee(4).' for return.'],
                ['q' => 'Is it easy to park in Patong?', 'a' => 'In the centre, not always. Use your hotel’s car park or a paid lot; a compact car makes it easier.'],
            ],
        ],

        'kata-karon' => [
            'name' => 'Kata & Karon',
            'regions' => [6, 5],
            'collections' => ['sedan', 'family', 'crossover'],
            'updated' => $u,
            'title' => 'Car Rental Kata & Karon, Phuket — Delivery '.$F->fee(6).' | Nightdestiny',
            'description' => 'Car rental in Kata and Karon with delivery for '.$F->fee(6).' each way. Automatic cars from '.$F->from().' per day for exploring the south-west of Phuket. Insurance included.',
            'h1' => 'Car rental in Kata & Karon',
            'intro' => '<p>Kata, Kata Noi and Karon are neighbouring beaches on the south-west coast, popular with families. They are among our lower-cost delivery areas: <b>'.$F->fee(6).'</b> each way for Kata and '.$F->fee(5).' for Karon.</p>',
            'sections' => [
                ['Why a car helps here', '<p>The beaches sit between hills, so walking between them is tiring in the heat, and taxis add up quickly for a family. With a car you can reach the Karon viewpoint, Big Buddha, Nai Harn beach or Phuket Town in well under an hour.</p>'],
                ['Roads and parking', '<ul><li>The coastal road between Kata and Nai Harn climbs a steep hill with sharp bends — drive slowly, especially after rain.</li><li>Beach-road parking fills up in high season; arrive early or use hotel parking.</li></ul>'],
                ['Recommended cars', '<p>Couples do fine with an '.$F->link('/cars/sedan/', 'economy sedan').'; families usually choose a '.$F->link('/cars/family/', '7-seater').' plus a child seat ('.$F->chair().' per day).</p>'],
            ],
            'faq' => [
                ['q' => 'How much is delivery to Kata or Karon?', 'a' => 'Kata '.$F->fee(6).', Karon '.$F->fee(5).' — each way.'],
                ['q' => 'Can I return the car at the airport?', 'a' => 'Yes, the airport return costs '.$F->fee(1).'.'],
            ],
        ],

        'rawai-nai-harn' => [
            'name' => 'Rawai & Nai Harn',
            'regions' => [12, 11],
            'collections' => ['sedan', 'crossover', 'suv'],
            'updated' => $u,
            'title' => 'Car Rental Rawai & Nai Harn, Phuket — Delivery '.$F->fee(12).' | Nightdestiny',
            'description' => 'Rent a car in Rawai and Nai Harn with delivery for '.$F->fee(12).': automatic cars from '.$F->from().' per day, monthly rental possible. Insurance and unlimited mileage included.',
            'h1' => 'Car rental in Rawai & Nai Harn',
            'intro' => '<p>Rawai and Nai Harn, at the southern tip of Phuket, are quieter areas where many visitors stay for weeks or months. Delivery or return costs <b>'.$F->fee(12).'</b> each way.</p>',
            'sections' => [
                ['Staying longer?', '<p>For stays of a month or more, a rental car is often simpler than daily taxis. The price is calculated per day by season — see '.$F->link('/guides/monthly-car-rental-phuket/', 'monthly rental examples').'.</p>'],
                ['Getting around', '<ul><li>Promthep Cape, the famous sunset viewpoint, is minutes away; its car park gets busy just before sunset.</li><li>Chalong (pier, temple) is next door — delivery to Chalong costs '.$F->fee(8).'.</li><li>The hill road towards Kata is steep and winding.</li></ul>'],
            ],
            'faq' => [
                ['q' => 'How much is delivery to Rawai or Nai Harn?', 'a' => $F->fee(12).' each way for both.'],
                ['q' => 'Can I rent a car in Rawai for a month?', 'a' => 'Yes, requests for up to a year can be sent online; the daily rate depends on the season.'],
            ],
        ],

        'bang-tao-laguna' => [
            'name' => 'Bang Tao & Laguna',
            'regions' => [17, 7],
            'collections' => ['premium', 'family', 'crossover'],
            'updated' => $u,
            'title' => 'Car Rental Bang Tao & Laguna, Phuket — Delivery '.$F->fee(17).' | Nightdestiny',
            'description' => 'Car rental in Bang Tao, Laguna and Cherng Talay with delivery for '.$F->fee(17).'. Family cars, SUVs and premium BMW / Mercedes from '.$F->from().' per day. Close to the airport.',
            'h1' => 'Car rental in Bang Tao & Laguna',
            'intro' => '<p>Bang Tao beach and the Laguna resort area (Cherng Talay) on the north-west coast are home to many villas and large resorts. Delivery or return costs <b>'.$F->fee(17).'</b> each way, and the airport is one of the shortest drives from here.</p>',
            'sections' => [
                ['Why rent here', '<p>Resorts and villas are spread out and the area is far from Patong and the south, so a car gives you the freedom to reach other beaches and Phuket Town without arranging transfers each time.</p>'],
                ['Nearby areas', '<p>Surin and Kamala are just south (delivery '.$F->fee(14).' and '.$F->fee(13).'); the airport is about 25–35 minutes north (approximate).</p>'],
                ['Popular choices', '<p>Villa guests often choose '.$F->link('/cars/family/', '7-seaters').' or '.$F->link('/cars/premium/', 'premium cars').'.</p>'],
            ],
            'faq' => [
                ['q' => 'How much is delivery to Bang Tao or Laguna?', 'a' => $F->fee(17).' each way.'],
                ['q' => 'Do you deliver to villas?', 'a' => 'The car is delivered within the area you choose; write your villa name in the comment and the manager confirms the handover point.'],
            ],
        ],

        'phuket-town' => [
            'name' => 'Phuket Town',
            'regions' => [15],
            'collections' => ['sedan', 'crossover', 'family'],
            'updated' => $u,
            'title' => 'Car Rental Phuket Town — Delivery '.$F->fee(15).' | Nightdestiny',
            'description' => 'Rent a car in Phuket Town (Old Town) with delivery for '.$F->fee(15).'. Automatic cars from '.$F->from().' per day, insurance included. Central base for the whole island.',
            'h1' => 'Car rental in Phuket Town',
            'intro' => '<p>Phuket Town, the island’s capital, is central: most beaches are within about 30–45 minutes (approximate). Our office is in '.\Rent\Business::LOCALITY.'. Delivery or return in Phuket Town costs <b>'.$F->fee(15).'</b> each way.</p>',
            'sections' => [
                ['Driving in the Old Town', '<ul><li>Streets in the Old Town are narrow and many are one-way — follow the signs closely.</li><li>On Sunday evenings Thalang Road becomes a walking street and is closed to cars.</li><li>Use parking lots rather than stopping on narrow streets.</li></ul>'],
                ['Good to know', '<p>From Phuket Town it is easy to reach the east coast, Chalong and the south. A compact '.$F->link('/cars/sedan/', 'sedan').' is the easiest car for town streets.</p>'],
            ],
            'faq' => [
                ['q' => 'How much is delivery in Phuket Town?', 'a' => $F->fee(15).' each way.'],
            ],
        ],
    ];
};
