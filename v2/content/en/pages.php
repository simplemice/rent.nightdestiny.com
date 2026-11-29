<?php

use Rent\Facts;
use Rent\View as V;
use Rent\Business as B;

/*
 * English page content. Facts come from $F (live data) — never type prices/fees/deposits here.
 * Every statement must be backed by the site's data, the original rental terms or the owner (see docs/seo/SEO-03 "Fact sources").
 */
return function (Facts $F): array {
    $updated = '2026-11-30';

    return [
        'quick_facts' => [
            ['Fleet', $F->carCount().' automatic cars: sedans, crossovers, SUVs, a pickup, minivans and premium BMW / Mercedes-Benz'],
            ['Daily price', 'from '.$F->from().' to '.$F->maxFrom().' per day in the current season, depending on the car'],
            ['Delivery', 'Phuket Airport and '.($F->regionCount() - 1).' areas of the island, '.$F->minFee().'–'.$F->maxFee().' each way'],
            ['Deposit', $F->depositMin().'–'.$F->depositMax().', refundable, depending on the car'],
            ['Included', 'insurance, unlimited mileage, 24/7 roadside assistance, additional driver'],
            ['Minimum rental', $F->minDays().' days'],
            ['Driver', 'age 23–65, at least 3 years of driving experience, licence category B and passport'],
            ['Booking', 'online request, no prepayment on the website; a manager confirms daily '.$F->hours()],
        ],

        'home_faq' => [
            ['q' => 'Where can I rent a car in Phuket?',
             'a' => 'Nightdestiny delivers rental cars to Phuket Airport and '.($F->regionCount() - 1).' areas of the island, including Patong, Kata, Karon, Rawai, Nai Harn, Bang Tao, Laguna and Phuket Town. Choose the car and the delivery area online and send a request; a manager confirms availability. '.$F->link('/locations/', 'See all delivery areas and fees').'.'],
            ['q' => 'Can I rent a car at Phuket Airport?',
             'a' => 'Yes. Delivery or return at Phuket Airport costs '.$F->fee(1).' each way. Add your flight number to the request so the handover can be arranged. '.$F->link('/locations/phuket-airport/', 'Airport car rental details').'.'],
            ['q' => 'What is the cheapest car to rent in Phuket?',
             'a' => 'The lowest daily prices are for sedans such as the Toyota Yaris Ativ and Mazda 2 — from '.$F->from('sedan').' per day in the current season. The total also depends on the season, delivery area and extras. '.$F->link('/cars/sedan/', 'Compare economy sedans').'.'],
            ['q' => 'Is insurance included in the rental price?',
             'a' => 'Yes. Every rental includes first-class insurance with third-party liability and theft protection. Extended insurance costs '.$F->insurancePct().'% of the rental price and removes your liability for damage if you report the incident in time. '.$F->link('/guides/car-rental-insurance-and-deposit/', 'Insurance and deposit explained').'.'],
            ['q' => 'Can I rent a car for a month?',
             'a' => 'Yes. Online requests are possible for up to one year; the price is calculated per day by season. '.$F->link('/guides/monthly-car-rental-phuket/', 'Monthly rental examples').'.'],
            ['q' => 'What documents do I need?',
             'a' => 'A valid passport and a valid category B driving licence (international or national). Drivers must be 23–65 years old with at least 3 years of experience. Thai rules for foreign drivers are summarised in our '.$F->link('/guides/documents-to-rent-a-car-in-thailand/', 'documents guide').'.'],
        ],

        'cars' => [
            'title' => 'Car Rental Prices in Phuket — All '.$F->carCount().' Cars | Nightdestiny',
            'description' => 'All '.$F->carCount().' rental cars in Phuket with daily prices from '.$F->from().', deposits and specifications: sedans, SUVs, 7-seaters, minivans and premium cars. Delivery to the airport and across the island.',
            'h1' => 'Cars for rent in Phuket',
            'intro' => '<p>All cars are automatic and come with insurance and unlimited mileage. The daily price depends on the season — set your dates to see the exact total including delivery.</p>',
        ],

        'locations_hub' => [
            'title' => 'Car Delivery Areas in Phuket — Fees by Area | Nightdestiny',
            'description' => 'Where we deliver rental cars in Phuket: the airport and '.($F->regionCount() - 1).' areas from Patong to Rawai, with the delivery fee for each area ('.$F->minFee().'–'.$F->maxFee().' each way).',
            'h1' => 'Car rental delivery areas in Phuket',
            'intro' => '<p>We deliver the car to the area you choose and collect it from the area where you return it. Each delivery and each return costs the fee of that area — for example, pick-up at the airport and return in Patong costs '.$F->fee(1).' + '.$F->fee(4).'. The booking form adds the fees automatically.</p>',
            'faq' => [
                ['q' => 'Is delivery free?', 'a' => 'No. Each delivery and return has a fixed fee by area, from '.$F->minFee().' to '.$F->maxFee().'. The fee is shown in the booking form before you send the request.'],
                ['q' => 'Can I return the car in a different area?', 'a' => 'Yes. Switch on “Return to a different location” in the booking form; the return fee of that area applies.'],
                ['q' => 'Can the car be delivered to my hotel or villa?', 'a' => 'The car is delivered within the area you choose. Write the name of your hotel or villa in the comment; the manager confirms the exact handover point and time.'],
            ],
        ],

        'guides_hub' => [
            'title' => 'Phuket Car Rental Guides — Costs, Documents, Driving | Nightdestiny',
            'description' => 'Practical guides for renting and driving a car in Phuket: prices, required documents and licences, insurance and deposit, driving rules and monthly rental.',
            'h1' => 'Phuket car rental guides',
            'intro' => '<p>Short, practical answers to the questions our customers ask most. Prices in the guides come from our current tariff; legal information links to official sources.</p>',
        ],

        'conditions' => [
            'updated' => $updated,
            'faq' => [
                ['q' => 'What are the age and experience requirements?', 'a' => 'Drivers must be 23–65 years old and have at least 3 years of driving experience.'],
                ['q' => 'What happens if I return the car late?', 'a' => 'Late return costs 200 THB per hour; a delay of three hours or more is charged at the daily rate. If the return is more than '.$F->extraHour().' hours later than the pick-up time of day, an extra rental day is calculated in the price.'],
                ['q' => 'Do I need to return the car with a full tank?', 'a' => 'Return it with the same fuel level as at pick-up, or pay the difference.'],
                ['q' => 'What does extended insurance cover?', 'a' => 'With extended insurance ('.$F->insurancePct().'% of the rental price) you are not liable for damage to the car, provided you report the incident in time. Without it, your liability is limited to the 10,000 THB excess in the cases listed in the terms. '.$F->link('/guides/car-rental-insurance-and-deposit/', 'More about insurance and deposit').'.'],
            ],
        ],

        'about' => [
            'title' => 'About Nightdestiny Car Rental in Phuket',
            'description' => 'Nightdestiny is a Phuket company offering self-drive car rental with delivery across the island, plus yacht rental, tours, apartments and villas, currency exchange and visa support.',
            'h1' => 'About Nightdestiny',
            'body' => '<p><b>'.B::NAME.'</b> ('.B::LEGAL_NAME.') is a Phuket-based company with an office in '.B::LOCALITY.'. We rent self-drive cars and deliver them to Phuket Airport and '.($F->regionCount() - 1).' areas of the island. Under the same roof we also arrange yacht and boat rental, tours, apartments and villas, currency exchange and visa support.</p>'
                .'<h2>Our cars</h2><p>The fleet has '.$F->carCount().' automatic cars — from economy sedans (from '.$F->from('sedan').' per day) to 7-seat SUVs, minivans and premium BMW and Mercedes-Benz models. Every rental includes insurance, unlimited mileage and 24/7 roadside assistance. '.$F->link('/cars/', 'See all cars and prices').'.</p>'
                .'<h2>How booking works</h2><p>You choose a car, dates and delivery area on the website and send a request — no payment is taken online. A manager contacts you to confirm availability and the handover details. We answer in English and Russian, daily '.$F->hours().'.</p>'
                .'<h2>Transparent prices</h2><p>The daily price, delivery fees, extras and deposit are calculated on the website before you send the request, using the same tariff the manager uses. '.$F->link('/rental-conditions/', 'Read the rental conditions').'.</p>',
        ],

        'contact' => [
            'title' => 'Contact Nightdestiny Car Rental Phuket — Phone, WhatsApp, Telegram',
            'description' => 'Contact Nightdestiny car rental in Phuket: phone and WhatsApp '.B::PHONE_DISPLAY.', Telegram @simplemice, office in '.B::LOCALITY.'. Open daily '.$F->hours().'.',
            'h1' => 'Contact us',
            'intro' => '<p>The fastest way to book is the '.$F->link('/booking/', 'online request form').' — the price is calculated instantly and the request goes straight to our managers. For questions, call or message us; we reply in English and Russian, daily '.$F->hours().'.</p>',
        ],

        // FAQ for each car page, built from the car's own data (different on every car).
        'car_faq' => function (array $car, array $q) use ($F): array {
            $seats = $car['seats_n'] ? $car['seats_n'].' seats' : $car['seats'];

            return [
                ['q' => 'How much does it cost to rent the '.$car['name'].' in Phuket?',
                 'a' => 'From '.V::money($q['per_day']).' per day in the current season'.($q['discount_percent'] ? ' (including a '.$q['discount_percent'].'% discount)' : '').'. The exact total for your dates, including delivery and extras, is calculated in the booking form.'],
                ['q' => 'What deposit is required for the '.$car['name'].'?',
                 'a' => 'The refundable deposit is '.V::money($car['deposit']).'.'],
                ['q' => 'How many people does the '.$car['name'].' seat?',
                 'a' => ucfirst($seats).' plus luggage. It has an automatic transmission, a '.$car['engine'].' l '.mb_strtolower(V::fuel($car)).' engine and air conditioning.'],
                ['q' => 'Can the '.$car['name'].' be delivered to Phuket Airport?',
                 'a' => 'Yes. Airport delivery costs '.$F->fee(1).' each way; other areas cost '.$F->minFee().'–'.$F->maxFee().'. '.$F->link('/locations/', 'Delivery areas').'.'],
            ];
        },
    ];
};
