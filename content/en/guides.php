<?php

use Rent\Facts;

/*
 * Guides. Company facts come from $F / the rental terms; legal facts are summarised from official Thai sources (embassy, thailand.go.th, TAT).
 * Rules: no invented statistics, no unverifiable claims; legal points are summaries.
 */
return function (Facts $F): array {
    $pub = '2026-11-30';
    $s = $F->seasonStarts();
    $ex = static function (int $id, ?string $date, int $days) use ($F) {
        return $date ? $F->example($id, $date, $days) : null;
    };
    $lowA = $ex(1, $s['low'], 30);
    $lowB = $ex(10, $s['low'], 30);
    $highA = $ex(1, $s['high'], 30);
    $highB = $ex(10, $s['high'], 30);

    return [
        'car-rental-phuket' => [
            'published' => $pub, 'updated' => $pub,
            'title' => 'Renting a Car in Phuket: Prices, Documents & Tips (Guide) | Nightdestiny',
            'description' => 'How much it costs to rent a car in Phuket, what is included, which documents you need and how delivery works — with real prices from our current tariff.',
            'h1' => 'Renting a car in Phuket: the complete guide',
            'lead' => 'Phuket is a large, hilly island and most sights are spread out. A rental car is often the most flexible and, for families, the cheapest way to get around. Here is what it costs and how it works with Nightdestiny.',
            'sections' => [
                ['Is it worth renting a car in Phuket?', '<p>If you plan to visit more than one beach, go on day trips or travel as a family, usually yes: you are independent of taxis and tours. If you will stay inside one resort area, you may not need a car every day — book only the days you need (minimum '.$F->minDays().' days).</p>'],
                ['How much does it cost?', '<p>Our daily prices currently range <b>from '.$F->from().' to '.$F->maxFrom().'</b> depending on the car (season prices, discounts included). Economy sedans start from '.$F->from('sedan').', 7-seaters from '.$F->from('family').', SUVs from '.$F->from('suv').'. The total for a booking consists of:</p><ul><li><b>Rental</b> — the daily price × number of days. The daily price changes with the season.</li><li><b>Delivery and return</b> — '.$F->minFee().' to '.$F->maxFee().' each way depending on the area ('.$F->link('/locations/', 'fees by area').').</li><li><b>Optional extras</b> — extended insurance '.$F->insurancePct().'% of the rental price, child seat '.$F->chair().' per day, SIM card with internet '.$F->sim().'.</li><li><b>Refundable deposit</b> — '.$F->depositMin().'–'.$F->depositMax().' depending on the car.</li></ul><p>If you return the car more than '.$F->extraHour().' hours later than the pick-up time of day, an extra day is charged.</p>'],
                ['What is included', '<p>Every rental includes first-class insurance (third-party liability and theft protection), unlimited mileage, permission to drive outside Phuket, 24/7 roadside assistance and an additional driver.</p>'],
                ['Documents', '<p>You need a valid passport and a valid category B driving licence (international or national), be 23–65 years old and have at least 3 years of driving experience. Thai law also has rules for foreign licences — see '.$F->link('/guides/documents-to-rent-a-car-in-thailand/', 'documents to rent a car in Thailand').'.</p>'],
                ['How booking works', '<ol><li>Choose a car, dates and delivery area — the website calculates the total.</li><li>Send the request with your name and phone number. No payment is taken online.</li><li>A manager confirms availability and the handover (daily '.$F->hours().').</li><li>At handover, check the car together and photograph any existing damage — both sides are responsible for recording the car’s condition.</li></ol>'],
                ['Tips', '<ul><li>For December–January, book early: it is the most expensive and busiest season.</li><li>Return the car with the same fuel level to avoid refuelling charges.</li><li>Arriving by plane? See '.$F->link('/locations/phuket-airport/', 'airport car rental').'.</li></ul>'],
            ],
            'faq' => [
                ['q' => 'How much does it cost to rent a car in Phuket per day?', 'a' => 'With Nightdestiny currently from '.$F->from().' per day for an economy sedan up to '.$F->maxFrom().' for a premium SUV, plus delivery '.$F->minFee().'–'.$F->maxFee().' each way.'],
                ['q' => 'Is there a minimum rental period?', 'a' => $F->minDays().' days.'],
            ],
            'related' => ['/cars/', '/locations/', '/guides/car-rental-insurance-and-deposit/'],
        ],

        'documents-to-rent-a-car-in-thailand' => [
            'published' => $pub, 'updated' => $pub,
            'title' => 'Documents to Rent a Car in Thailand: Licence, IDP, Passport | Nightdestiny',
            'description' => 'Which documents you need to rent and drive a car in Thailand as a tourist: passport, driving licence and International Driving Permit.',
            'h1' => 'Documents to rent a car in Thailand',
            'lead' => 'Two sets of rules matter: what the rental company asks for, and what Thai law requires from foreign drivers on the road. Both are summarised below.',
            'sections' => [
                ['What Nightdestiny asks for', '<ul><li>A valid passport with an entry stamp allowing you to stay in Thailand legally.</li><li>A valid driving licence, category B, international or national.</li><li>Driver age 23–65 and at least 3 years of driving experience.</li></ul><p>Requirements apply to every driver, including an additional driver.</p>'],
                ['What Thai law requires from foreign drivers', '<p>According to the Royal Thai Embassy in London, visitors driving in Thailand must hold an <b>International Driving Permit (IDP)</b>, carried together with their national licence. The Thai government portal notes that licences from ASEAN member countries can be used directly. Police checks are carried out regularly, and driving without a valid licence is an offence.</p><p>Get your IDP in your home country before travelling. Rules can change — check with your embassy or the Thai Department of Land Transport before the trip.</p>'],
                ['Why it matters for insurance', '<p>Insurance assumes the driver is legally allowed to drive. Driving without the required licence can create serious problems after an accident — make sure your documents are in order before you take the car.</p>'],
                ['Checklist', '<ul><li>Passport (original)</li><li>National driving licence</li><li>International Driving Permit (unless your licence is from an ASEAN country)</li><li>Phone number for the booking — WhatsApp or Telegram is convenient</li></ul>'],
            ],
            'faq' => [
                ['q' => 'Do I need an International Driving Permit in Thailand?', 'a' => 'For most foreign tourists, yes — the Royal Thai Embassy states that an international licence is required by law for visitors driving in Thailand; ASEAN licences are an exception. Check the current rules with your embassy before travelling.'],
                ['q' => 'What is the minimum age to rent a car?', 'a' => 'With Nightdestiny: 23 years, with at least 3 years of driving experience (maximum age 65).'],
            ],
            'related' => ['/rental-conditions/', '/guides/driving-in-phuket/', '/booking/'],
        ],

        'driving-in-phuket' => [
            'published' => $pub, 'updated' => $pub,
            'title' => 'Driving in Phuket: Rules & Tips for Tourists | Nightdestiny',
            'description' => 'Essential rules for driving a rental car in Phuket: driving on the left, seat belts for all passengers, alcohol limits, hills, rain and motorbikes.',
            'h1' => 'Driving in Phuket: rules and practical tips',
            'lead' => 'Driving in Phuket is straightforward once you know the local rules and the main challenges: hills, motorbikes and sudden tropical rain.',
            'sections' => [
                ['Key rules', '<ul><li><b>Traffic drives on the left</b> and cars sold in Thailand are right-hand drive. All our cars have automatic transmission.</li><li><b>Seat belts for everyone</b>: since September 2022 the driver and all passengers, including rear-seat passengers, must wear a seat belt; the fine is up to 2,000 THB.</li><li><b>Young children</b> should travel in a child seat — you can add one to your rental for '.$F->chair().' per day.</li><li><b>Alcohol</b>: the general limit is 0.05% blood alcohol (lower for new drivers). Penalties include fines and possible imprisonment — do not drink and drive.</li><li><b>Documents</b>: carry your licence, IDP and passport (or a copy) — see '.$F->link('/guides/documents-to-rent-a-car-in-thailand/', 'documents').'.</li></ul>'],
                ['Practical tips', '<ul><li><b>Motorbikes</b> overtake on both sides — check mirrors before every turn or lane change.</li><li><b>Hills</b>: the roads over Patong Hill and between Kata and Nai Harn are steep and winding. Use a low gear downhill instead of riding the brakes.</li><li><b>Rain</b>: during the rainy season (roughly May to October) heavy showers make roads slippery; slow down and keep your distance.</li><li><b>U-turns</b> are common on main roads — expect cars to slow down suddenly in the right lane.</li><li><b>Parking</b>: use car parks in busy areas; tips for each area are on our '.$F->link('/locations/', 'location pages').'.</li></ul>'],
                ['Fuel', '<p>Petrol stations are easy to find around the island. Check the fuel type for your car — it is shown on every car page (petrol A91/A95 or diesel). Return the car with the same fuel level as at pick-up.</p>'],
                ['If something happens', '<ul><li>Emergency medical: 1669</li><li>Police: 191</li><li>Tourist Police: 1155</li></ul><p>In case of an accident or damage, inform us immediately — this matters for your insurance (see '.$F->link('/guides/car-rental-insurance-and-deposit/', 'insurance').'). Roadside assistance is available 24/7.</p>'],
            ],
            'faq' => [
                ['q' => 'Which side of the road do they drive on in Phuket?', 'a' => 'On the left.'],
                ['q' => 'Do rear passengers need seat belts in Thailand?', 'a' => 'Yes. Since September 2022 all passengers must wear seat belts; the fine is up to 2,000 THB.'],
            ],
            'related' => ['/cars/', '/locations/', '/guides/car-rental-insurance-and-deposit/'],
        ],

        'car-rental-insurance-and-deposit' => [
            'published' => $pub, 'updated' => $pub,
            'title' => 'Car Rental Insurance & Deposit in Phuket Explained | Nightdestiny',
            'description' => 'What insurance is included in a Nightdestiny rental, how the 10,000 THB excess and extended insurance work, how much the deposit is for each car and which extra charges can apply.',
            'h1' => 'Car rental insurance and deposit in Phuket',
            'lead' => 'This guide explains our own insurance terms and deposits. It is a summary — the binding text is in the '.$F->link('/rental-conditions/', 'rental conditions').'.',
            'sections' => [
                ['Included in every rental', '<p>First-class insurance with third-party liability and theft protection is included in the price.</p>'],
                ['Excess: when you pay for damage', '<p>Without extended insurance, in case of a breakdown or damage you are liable up to the <b>insurance excess of 10,000 THB</b> if:</p><ul><li>you did not notify us of the damage in time,</li><li>you were at fault in the accident, or</li><li>there is no identified third party who caused the damage.</li></ul>'],
                ['Extended insurance', '<p>Extended insurance costs <b>'.$F->insurancePct().'% of the rental price</b>. With it you are <b>not liable</b> for damage to the car, provided you notify us of the incident in time. It is especially worth considering for '.$F->link('/cars/premium/', 'premium cars').'.</p>'],
                ['Deposit', '<p>A refundable deposit is required for every rental. It depends on the car:</p><ul><li>Economy sedans: from '.$F->depositMin('sedan').'</li><li>SUVs: '.$F->depositMin('suv').'–'.$F->depositMax('suv').'</li><li>7-seaters: '.$F->depositMin('family').'–'.$F->depositMax('family').'</li><li>Premium cars: '.$F->depositMin('premium').'–'.$F->depositMax('premium').'</li></ul><p>The exact deposit is shown on every car page and in the booking form. Payment details are confirmed by the manager.</p>'],
                ['Other charges to know about', '<ul><li>Parking fees and traffic fines are paid by the renter.</li><li>Fuel: return with the same level or pay the difference.</li><li>Dirty car: car wash 300 THB. Smoking in the car: 2,000 THB (cleaning and cabin filter).</li><li>Late return: 200 THB per hour; three hours or more is charged at the daily rate.</li></ul>'],
            ],
            'faq' => [
                ['q' => 'Is insurance included in the rental price?', 'a' => 'Yes, first-class insurance with third-party liability and theft protection. Extended insurance ('.$F->insurancePct().'% of the rental price) is optional.'],
                ['q' => 'How much is the deposit?', 'a' => $F->depositMin().' to '.$F->depositMax().' depending on the car; it is refundable.'],
            ],
            'related' => ['/rental-conditions/', '/cars/', '/booking/'],
        ],

        'monthly-car-rental-phuket' => [
            'published' => $pub, 'updated' => $pub,
            'title' => 'Monthly Car Rental Phuket: Real Price Examples | Nightdestiny',
            'description' => 'Renting a car in Phuket for a month or longer: how long-term prices are calculated, real 30-day examples from our tariff for low and high season, deposit and how to request.',
            'h1' => 'Monthly car rental in Phuket',
            'lead' => 'Staying in Phuket for a month or longer? Here is how long-term rental works with Nightdestiny and what 30 days actually cost, calculated with our current tariff.',
            'sections' => [
                ['How the price is calculated', '<p>There is no separate monthly tariff: the price is the daily rate for each day of the rental, and the daily rate depends on the season. A month in low season therefore costs noticeably less than a month over New Year. Online requests can be sent for up to one year; for anything longer, contact us.</p>'],
                ['30-day examples', ($lowA || $highA ? '<p>Delivery and return at the airport, no extras (calculated on '.date('d.m.Y').'):</p><table class="table"><thead><tr><th>Car</th><th>Start</th><th>30 days total</th><th>Per day</th></tr></thead><tbody>'
                    .($lowA ? '<tr><td>'.$F->car(1).'</td><td>'.$lowA['start'].'</td><td>'.$lowA['total'].'</td><td>'.$lowA['per_day'].'</td></tr><tr><td>'.$F->car(10).'</td><td>'.$lowB['start'].'</td><td>'.$lowB['total'].'</td><td>'.$lowB['per_day'].'</td></tr>' : '')
                    .($highA ? '<tr><td>'.$F->car(1).'</td><td>'.$highA['start'].'</td><td>'.$highA['total'].'</td><td>'.$highA['per_day'].'</td></tr><tr><td>'.$F->car(10).'</td><td>'.$highB['start'].'</td><td>'.$highB['total'].'</td><td>'.$highB['per_day'].'</td></tr>' : '')
                    .'</tbody></table><p class="note">Examples only. Your exact price depends on dates, car, delivery area and extras — the booking form shows it before you send a request.</p>' : '<p>Set your dates in the booking form to see the exact 30-day price.</p>')],
                ['Deposit and conditions', '<p>The same refundable deposit applies as for short rentals ('.$F->depositMin().'–'.$F->depositMax().' depending on the car), and the same '.$F->link('/rental-conditions/', 'rental conditions').'. Insurance, unlimited mileage and 24/7 roadside assistance are included for the whole period.</p>'],
                ['Tips for long stays', '<ul><li>Choose a car that suits daily life: an economy sedan is cheapest to run; families often prefer a '.$F->link('/cars/family/', '7-seater').'.</li><li>Book early for December–January.</li><li>Popular areas for long stays include '.$F->link('/locations/rawai-nai-harn/', 'Rawai & Nai Harn').' and '.$F->link('/locations/bang-tao-laguna/', 'Bang Tao & Laguna').'.</li></ul>'],
            ],
            'faq' => [
                ['q' => 'Can I rent a car for one month in Phuket?', 'a' => 'Yes. Send a request with your dates; the website calculates the price for the whole period.'],
                ['q' => 'Is there a monthly discount?', 'a' => 'The website price is calculated per day by season. For rentals longer than a month, ask the manager about individual terms.'],
            ],
            'related' => ['/cars/sedan/', '/locations/rawai-nai-harn/', '/booking/'],
        ],
    ];
};
