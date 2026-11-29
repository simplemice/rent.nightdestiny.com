<?php

/*
 * Display metadata for cars.php (which is kept byte-identical to the original app/payload/cars.php).
 *   slug      – URL part: /cars/{id}-{slug}/   (id stays the stable key, so old /car.php?car=N redirects 1:1)
 *   name      – optional display-name override (fixes typos in cars.php without touching the source data)
 *   category  – normalised body type for filters (cars.php "type" has typos / wrong values, see docs/01-AUDIT.md D2)
 *   premium   – shown in the "Премиум" filter
 *   gallery   – optional extra photos (file names in public/assets/img/cars/). Only real fleet photos belong here.
 */

return [
    1 => ['slug' => 'toyota-yaris-ativ', 'category' => 'sedan'],
    2 => ['slug' => 'mazda-2', 'category' => 'sedan'],
    3 => ['slug' => 'toyota-yaris-ativ-2023', 'category' => 'sedan'],
    4 => ['slug' => 'toyota-vios', 'category' => 'sedan'],
    5 => ['slug' => 'honda-city', 'category' => 'sedan'],
    6 => ['slug' => 'toyota-corolla-altis', 'category' => 'sedan'],
    7 => ['slug' => 'toyota-camry', 'category' => 'sedan'],
    8 => ['slug' => 'toyota-veloz', 'category' => 'minivan'],
    10 => ['slug' => 'toyota-fortuner', 'category' => 'suv'],
    11 => ['slug' => 'toyota-corolla-cross', 'category' => 'crossover'],
    12 => ['slug' => 'mg-zs', 'category' => 'crossover'],
    13 => ['slug' => 'hyundai-h1-vip', 'category' => 'minivan'],
    14 => ['slug' => 'ford-ranger', 'category' => 'pickup'],
    15 => ['slug' => 'ford-everest', 'category' => 'suv'],
    16 => ['slug' => 'mitsubishi-pajero', 'category' => 'suv', 'name' => 'Mitsubishi Pajero'],
    17 => ['slug' => 'mitsubishi-xpander', 'category' => 'minivan', 'name' => 'Mitsubishi Xpander'],
    18 => ['slug' => 'bmw-x1', 'category' => 'crossover', 'premium' => true],
    19 => ['slug' => 'bmw-x5', 'category' => 'suv', 'premium' => true],
    20 => ['slug' => 'bmw-320-gt', 'category' => 'sedan', 'premium' => true, 'name' => 'BMW 320 GT'],
    21 => ['slug' => 'mercedes-cla', 'category' => 'sedan', 'premium' => true, 'name' => 'Mercedes-Benz CLA'],
];
