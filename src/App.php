<?php

declare(strict_types=1);

namespace Rent;

/** Front controller: routing + public page handlers. */
final class App
{
    private Catalog $catalog;
    private Pricing $pricing;
    private Facts $facts;
    /** Request path without the language prefix. */
    private string $path = '/';

    /** Static pages that only exist in one form (no trailing-slash redirect, no language prefix). */
    private const ROOT_FILES = ['/sitemap.xml', '/robots.txt', '/llms.txt'];

    public function __construct()
    {
        $this->catalog = Catalog::instance();
        $this->pricing = new Pricing($this->catalog);
        $this->facts = new Facts($this->catalog);
    }

    public function run(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $path = rawurldecode((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
        if (str_starts_with($path, '/admin')) {
            Security::sendSecurityHeaders(true);
            (new Admin\Controller())->handle($method, $path);

            return;
        }
        Security::sendSecurityHeaders();
        if (in_array($method, ['GET', 'HEAD'], true)) {
            // Exchange rate: if the stored rate is older than the refresh interval, refresh it AFTER this response is sent.
            register_shutdown_function([Currency::class, 'refreshIfDue']);
        }

        // Language: English at /, Russian under /ru/. /en/… is redirected to the unprefixed URL.
        if (preg_match('#^/(ru|en)(/.*)?$#', $path, $lm)) {
            if ($lm[1] === 'en') {
                $this->redirect(($lm[2] ?? '/').self::qs(), 301);

                return;
            }
            if (!isset($lm[2])) {
                $this->redirect('/ru/'.self::qs(), 301);

                return;
            }
            I18n::set('ru');
            $path = $lm[2];
        }
        $this->path = $path;

        // One URL per page: add the trailing slash to extension-less page paths (never for files, APIs or POSTs).
        if ($method === 'GET' && $path !== '/' && !str_ends_with($path, '/') && !str_contains($path, '.') && !str_starts_with($path, '/api/')) {
            $this->redirect(I18n::url($path.'/').self::qs(), 301);

            return;
        }

        try {
            match (true) {
                $path === '/' => $this->home(),
                $path === '/cars/' => $this->cars(null),
                (bool)preg_match('#^/cars/(\d+)(?:-([a-z0-9-]*))?/$#', $path, $m) => $this->car((int)$m[1], $path),
                (bool)preg_match('#^/cars/([a-z][a-z-]*)/$#', $path, $m) && in_array($m[1], Facts::COLLECTIONS, true) => $this->cars($m[1]),
                $path === '/locations/' => $this->locations(),
                (bool)preg_match('#^/locations/([a-z-]+)/$#', $path, $m) => $this->location($m[1]),
                $path === '/guides/' => $this->guides(),
                (bool)preg_match('#^/guides/([a-z0-9-]+)/$#', $path, $m) => $this->guide($m[1]),
                $path === '/rental-conditions/' => $this->conditions(),
                $path === '/conditions/' => $this->redirect(I18n::url('/rental-conditions/'), 301),
                $path === '/about/' => $this->about(),
                $path === '/contact/' => $this->contact(),
                $path === '/booking/' && $method === 'POST' => $this->submit(),
                $path === '/booking/' => $this->bookingPage(),
                $path === '/api/quote' => $this->quoteApi(),
                $path === '/api/wa-click' => $this->whatsappClick(),
                in_array($path, self::ROOT_FILES, true) && I18n::locale() === 'en' => match ($path) {
                    '/sitemap.xml' => $this->sitemap(),
                    '/robots.txt' => $this->robots(),
                    '/llms.txt' => $this->llms(),
                },
                // ---- legacy URLs (old site) → permanent redirects, see docs/05-SEO-URLS.md ----
                // The old site was Russian-only, so old car URLs go to the Russian version.
                $path === '/car.php' => $this->legacyCar(),
                $path === '/index.php' => $this->redirect(I18n::url('/').self::qs(), 301),
                $path === '/sitemap.php' => $this->redirect('/sitemap.xml', 301),
                $path === '/404.php' => $this->notFound(),
                $path === '/api/send.php' => $this->legacySend(),
                default => $this->notFound(),
            };
        } catch (\Throwable $e) {
            error_log('[app] '.get_class($e).': '.$e->getMessage().' @ '.$e->getFile().':'.$e->getLine());
            if (!headers_sent()) {
                http_response_code(500);
            }
            if (Config::isDev()) {
                echo '<pre>'.View::e((string)$e).'</pre>';
            } else {
                echo View::render('error', ['seo' => ['title' => __('seo.error'), 'robots' => 'noindex']]);
            }
        }
    }

    // ------------------------------------------------------------------ pages

    private function home(): void
    {
        $rental = Rental::fromArray($_GET, $this->catalog);
        $cars = $this->catalog->availableCars($rental->from, $rental->to);
        // "Popular cars": 3 random available cars, different on every page load.
        $featured = array_values($cars);
        shuffle($featured);
        $featured = array_slice($featured, 0, 3);
        header('Cache-Control: no-cache, private');   // browsers/Cloudflare must not keep one selection
        $collections = [];
        foreach (Facts::COLLECTIONS as $key) {
            $list = $this->facts->cars($key);
            if ($list) {
                $collections[$key] = ['count' => count($list), 'from' => $this->facts->fromRaw($key), 'car' => $this->collectionCover($key, $list)];
            }
        }
        $pages = Content::get('pages');

        $this->html('home', [
            'rental' => $rental,
            'catalog' => $this->catalog,
            'facts' => $this->facts,
            'featured' => $featured,
            'quotes' => $this->quotes($featured, $rental),
            'collections' => $collections,
            'carCount' => count($cars),
            'faq' => $pages['home_faq'],
            'quickFacts' => $pages['quick_facts'],
            'locations' => Content::get('locations'),
            'guides' => Content::get('guides'),
            'seo' => [
                'title' => __('seo.home_title', count($cars)),
                'description' => __('seo.home_desc', count($cars)),
                'path' => '/',
                'robots' => $_GET ? 'noindex, follow' : null,
                'preload_car' => $this->catalog->car(19), 'preload_sizes' => '(min-width: 900px) 50vw, 90vw',
                'schema' => array_values(array_filter([
                    Schema::website(), Schema::business($this->catalog),
                    Schema::page('WebPage', '/', __('seo.home_title', count($cars)), __('seo.home_desc', count($cars))),
                    Schema::faq($pages['home_faq']),
                ])),
            ],
        ]);
    }

    /** /cars/ (all) or /cars/{collection}/. Old ?category=…, ?class=premium, ?seats=7 URLs redirect to collection URLs. */
    private function cars(?string $collection): void
    {
        if ($collection === null) {
            $legacy = match (true) {
                is_string($_GET['category'] ?? null) && in_array($_GET['category'], Facts::COLLECTIONS, true) => $_GET['category'],
                ($_GET['class'] ?? '') === 'premium' => 'premium',
                ($_GET['seats'] ?? '') === '7' => 'family',
                default => null,
            };
            if ($legacy) {
                $q = $_GET;
                unset($q['category'], $q['class'], $q['seats']);
                $this->redirect(View::u('/cars/'.$legacy.'/', $q), 301);

                return;
            }
        }
        $rental = Rental::fromArray($_GET, $this->catalog);
        $all = $this->catalog->availableCars($rental->from, $rental->to);
        $sort = in_array($_GET['sort'] ?? '', ['price_asc', 'price_desc', 'seats'], true) ? $_GET['sort'] : 'price_asc';
        $inCollection = $collection ? $this->facts->cars($collection) : $all;
        $list = array_intersect_key($all, $inCollection);
        $quotes = $this->quotes($list, $rental);
        uasort($list, fn ($a, $b) => match ($sort) {
            'price_desc' => $quotes[$b['id']]['per_day'] <=> $quotes[$a['id']]['per_day'],
            'seats' => [$b['seats_n'], $quotes[$a['id']]['per_day']] <=> [$a['seats_n'], $quotes[$b['id']]['per_day']],
            default => $quotes[$a['id']]['per_day'] <=> $quotes[$b['id']]['per_day'],
        });

        $content = $collection ? Content::item('collections', $collection) : Content::get('pages')['cars'];
        $path = '/cars/'.($collection ? $collection.'/' : '');
        $crumbs = [[__('bc.home'), '/'], [__('bc.cars'), '/cars/']];
        if ($collection) {
            $crumbs[] = [$content['h1'], $path];
        }
        $this->html('cars', [
            'rental' => $rental,
            'catalog' => $this->catalog,
            'list' => $list,
            'quotes' => $quotes,
            'collection' => $collection,
            'sort' => $sort,
            'total' => count($all),
            'page' => $content,
            'seo' => [
                'title' => $content['title'],
                'description' => $content['description'],
                'path' => $path,
                // Sorted / date-specific variants are noindex; the canonical points to the clean list.
                'robots' => $_GET ? 'noindex, follow' : null,
                'schema' => array_values(array_filter([
                    Schema::breadcrumbs($crumbs),
                    Schema::page('CollectionPage', $path, $content['h1'], $content['description'], ['mainEntity' => Schema::itemList($list)]),
                    Schema::faq($content['faq'] ?? []),
                ])),
            ],
        ]);
    }

    private function car(int $id, string $path): void
    {
        $car = $this->catalog->car($id);
        if (!$car) {
            $this->notFound();

            return;
        }
        $canonical = Catalog::url($car);
        if ($path !== $canonical) {
            $this->redirect(I18n::url($canonical).self::qs(), 301);

            return;
        }
        $rental = Rental::fromArray($_GET, $this->catalog);
        $available = $this->catalog->isAvailable($car, $rental->from, $rental->to);
        $quote = $this->pricing->quote($car, $rental);
        $similar = array_slice(array_filter($this->catalog->cars(), fn ($c) => $c['category'] === $car['category'] && $c['id'] !== $car['id']), 0, 3, true);
        $faq = (Content::get('pages')['car_faq'])($car, $this->pricing->quote($car, Rental::defaults($this->catalog)));

        $seats = $car['seats_n'] ? __('spec.seats', $car['seats_n']).', ' : '';
        $desc = __('seo.car_desc', $car['name'], $car['year'], __('cat1.'.$car['category']), $seats, $car['engine'],
            View::money($this->fromPrice($car)), View::money($car['deposit']));

        $this->html('car', [
            'car' => $car,
            'rental' => $rental,
            'catalog' => $this->catalog,
            'quote' => $quote,
            'available' => $available,
            'reviews' => $this->catalog->reviews($id),
            'similar' => $similar,
            'similarQuotes' => $this->quotes($similar, $rental),
            'form' => $this->formTokens(),
            'faq' => $faq,
            'collections' => array_values(array_filter(Facts::COLLECTIONS, fn ($k) => isset($this->facts->cars($k)[$id]))),
            'seo' => [
                'title' => __('seo.car_title', $car['name'], $car['year'], View::money($this->fromPrice($car))),
                'description' => $desc,
                'path' => $canonical,
                'robots' => $_GET ? 'noindex, follow' : null,
                'og_image' => View::abs(View::carImagePath($car, 800, 'png') ?? Catalog::imageUrl($car['image'])),
                'preload_car' => $car, 'preload_sizes' => '(min-width: 1060px) 60vw, 100vw',
                'schema' => [
                    Schema::breadcrumbs([[__('bc.home'), '/'], [__('bc.cars'), '/cars/'], [$car['name'], $canonical]]),
                    Schema::page('ItemPage', $canonical, $car['name'].' '.$car['year'], $desc, ['mainEntity' => ['@id' => View::abs(I18n::url($canonical)).'#car']]),
                    Schema::car($car),
                    Schema::faq($faq),
                ],
            ],
        ]);
    }

    private function locations(): void
    {
        $pages = Content::get('pages');
        $hub = $pages['locations_hub'];
        $this->html('locations', [
            'catalog' => $this->catalog,
            'facts' => $this->facts,
            'hub' => $hub,
            'locations' => Content::get('locations'),
            'seo' => [
                'title' => $hub['title'],
                'description' => $hub['description'],
                'path' => '/locations/',
                'schema' => array_values(array_filter([
                    Schema::breadcrumbs([[__('bc.home'), '/'], [$hub['h1'], '/locations/']]),
                    Schema::page('CollectionPage', '/locations/', $hub['h1'], $hub['description']),
                    Schema::faq($hub['faq'] ?? []),
                ])),
            ],
        ]);
    }

    private function location(string $slug): void
    {
        $loc = Content::item('locations', $slug);
        if (!$loc) {
            $this->notFound();

            return;
        }
        $path = '/locations/'.$slug.'/';
        $cars = [];
        foreach ($loc['collections'] as $key) {
            $cars += $this->facts->cars($key);
        }
        $cars = array_slice($cars, 0, 3, true);
        $rental = Rental::fromArray(['place_from' => $loc['regions'][0]], $this->catalog);
        $hubName = Content::get('pages')['locations_hub']['h1'];
        $this->html('location', [
            'loc' => $loc,
            'slug' => $slug,
            'catalog' => $this->catalog,
            'facts' => $this->facts,
            'cars' => $cars,
            'quotes' => $this->quotes($cars, $rental),
            'rental' => $rental,
            'others' => array_diff_key(Content::get('locations'), [$slug => 1]),
            'seo' => [
                'title' => $loc['title'],
                'description' => $loc['description'],
                'path' => $path,
                'schema' => array_values(array_filter([
                    Schema::breadcrumbs([[__('bc.home'), '/'], [$hubName, '/locations/'], [$loc['name'], $path]]),
                    Schema::page('WebPage', $path, $loc['h1'], $loc['description'], ['dateModified' => $loc['updated'], 'provider' => ['@id' => Schema::id('business')]]),
                    Schema::faq($loc['faq']),
                ])),
            ],
        ]);
    }

    private function guides(): void
    {
        $hub = Content::get('pages')['guides_hub'];
        $this->html('guides', [
            'hub' => $hub,
            'guides' => Content::get('guides'),
            'seo' => [
                'title' => $hub['title'],
                'description' => $hub['description'],
                'path' => '/guides/',
                'schema' => [
                    Schema::breadcrumbs([[__('bc.home'), '/'], [$hub['h1'], '/guides/']]),
                    Schema::page('CollectionPage', '/guides/', $hub['h1'], $hub['description']),
                ],
            ],
        ]);
    }

    private function guide(string $slug): void
    {
        $g = Content::item('guides', $slug);
        if (!$g) {
            $this->notFound();

            return;
        }
        $path = '/guides/'.$slug.'/';
        $hubName = Content::get('pages')['guides_hub']['h1'];
        $this->html('guide', [
            'g' => $g,
            'slug' => $slug,
            'facts' => $this->facts,
            'others' => array_diff_key(Content::get('guides'), [$slug => 1]),
            'seo' => [
                'title' => $g['title'],
                'description' => $g['description'],
                'path' => $path,
                'og_type' => 'article',
                'schema' => array_values(array_filter([
                    Schema::breadcrumbs([[__('bc.home'), '/'], [$hubName, '/guides/'], [$g['h1'], $path]]),
                    Schema::article($path, $g['h1'], $g['description'], $g['updated'], $g['published']),
                    Schema::faq($g['faq'] ?? []),
                ])),
            ],
        ]);
    }

    private function bookingPage(): void
    {
        $rental = Rental::fromArray($_GET, $this->catalog);
        $carId = is_scalar($_GET['car'] ?? null) ? (int)$_GET['car'] : 0;
        $car = $this->catalog->car($carId);
        $this->html('booking', [
            'rental' => $rental,
            'catalog' => $this->catalog,
            'car' => $car,
            'quote' => $car ? $this->pricing->quote($car, $rental) : null,
            'form' => $this->formTokens(),
            'seo' => [
                'title' => __('seo.booking_title'),
                'description' => __('seo.booking_desc'),
                'path' => '/booking/',
                'robots' => $_GET ? 'noindex, follow' : null,
                'schema' => [Schema::breadcrumbs([[__('bc.home'), '/'], [__('bk.crumb'), '/booking/']])],
            ],
        ]);
    }

    private function conditions(): void
    {
        $c = Content::get('pages')['conditions'];
        $this->html('conditions', [
            'catalog' => $this->catalog,
            'facts' => $this->facts,
            'page' => $c,
            'seo' => [
                'title' => __('seo.cond_title'),
                'description' => __('seo.cond_desc'),
                'path' => '/rental-conditions/',
                'schema' => array_values(array_filter([
                    Schema::breadcrumbs([[__('bc.home'), '/'], [__('bc.cond'), '/rental-conditions/']]),
                    Schema::page('WebPage', '/rental-conditions/', __('cond.h'), __('seo.cond_desc'), ['dateModified' => $c['updated']]),
                    Schema::faq($c['faq']),
                ])),
            ],
        ]);
    }

    private function about(): void
    {
        $p = Content::get('pages')['about'];
        $this->html('about', [
            'p' => $p,
            'facts' => $this->facts,
            'catalog' => $this->catalog,
            'seo' => [
                'title' => $p['title'],
                'description' => $p['description'],
                'path' => '/about/',
                'schema' => [
                    Schema::breadcrumbs([[__('bc.home'), '/'], [$p['h1'], '/about/']]),
                    Schema::page('AboutPage', '/about/', $p['h1'], $p['description'], ['mainEntity' => ['@id' => Schema::id('business')]]),
                    Schema::business($this->catalog),
                ],
            ],
        ]);
    }

    private function contact(): void
    {
        $p = Content::get('pages')['contact'];
        $this->html('contact', [
            'p' => $p,
            'facts' => $this->facts,
            'catalog' => $this->catalog,
            'seo' => [
                'title' => $p['title'],
                'description' => $p['description'],
                'path' => '/contact/',
                'schema' => [
                    Schema::breadcrumbs([[__('bc.home'), '/'], [$p['h1'], '/contact/']]),
                    Schema::page('ContactPage', '/contact/', $p['h1'], $p['description'], ['mainEntity' => ['@id' => Schema::id('business')]]),
                    Schema::business($this->catalog),
                ],
            ],
        ]);
    }

    // ------------------------------------------------------------------ booking

    private function submit(): void
    {
        $wantsJson = str_contains((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
        $service = new BookingService($this->catalog, $this->pricing, new BookingRepository());
        $result = $service->submit($_POST);

        $messages = [
            'csrf' => __('msg.csrf'),
            'spam' => __('msg.spam'),
            'rate_limited' => __('msg.rate'),
            'invalid' => __('msg.invalid'),
        ];
        $httpCodes = ['csrf' => 403, 'spam' => 400, 'rate_limited' => 429, 'invalid' => 422];

        if ($result['ok']) {
            $b = $result['booking'];
            if ($result['code'] === 'created') {
                http_response_code(201);
            }
            $payload = [
                'ok' => true,
                'duplicate' => !empty($result['duplicate']),
                'request_id' => $b['public_id'],
                // "notified" tells the visitor honestly whether the manager has already been alerted.
                'notified' => $b['telegram_status'] === 'sent',
                'summary' => [
                    'car' => $b['car_name'],
                    'pickup' => (new \DateTimeImmutable($b['pickup_at']))->format('d.m.Y H:i').', '.$b['pickup_location'],
                    'return' => (new \DateTimeImmutable($b['return_at']))->format('d.m.Y H:i').', '.$b['return_location'],
                    'total' => View::amount($b['price_total'], (string)$b['currency']),
                    'deposit' => View::amount($b['deposit'], (string)$b['currency']),
                ],
            ];
            if ($wantsJson) {
                $this->json($payload, $result['code'] === 'created' ? 201 : 200);

                return;
            }
            $this->html('booking-result', ['result' => $payload, 'seo' => ['title' => __('seo.sent'), 'robots' => 'noindex']]);

            return;
        }

        http_response_code($httpCodes[$result['code']] ?? 400);
        $payload = ['ok' => false, 'code' => $result['code'], 'message' => $messages[$result['code']] ?? __('msg.error'), 'errors' => $result['errors'] ?? []];
        if ($wantsJson) {
            $this->json($payload, $httpCodes[$result['code']] ?? 400);

            return;
        }
        // No-JS fallback: re-render the booking form with errors and the visitor's input.
        $rental = Rental::fromArray($_POST, $this->catalog);
        $car = $this->catalog->car(is_scalar($_POST['car'] ?? null) ? (int)$_POST['car'] : 0);
        $this->html('booking', [
            'rental' => $rental,
            'catalog' => $this->catalog,
            'car' => $car,
            'quote' => $car ? $this->pricing->quote($car, $rental) : null,
            'form' => $this->formTokens(),
            'old' => $_POST,
            'errors' => $payload['errors'],
            'formMessage' => $payload['message'],
            'seo' => ['title' => __('seo.booking_title'), 'robots' => 'noindex'],
        ]);
    }

    /**
     * Beacon endpoint: "a visitor clicked a WhatsApp link". Always answers 204 (the browser ignores the answer and must never
     * be slowed down); abusive or malformed requests are silently dropped. Same-origin POST only, 4 KB max, rate-limited per IP.
     */
    private function whatsappClick(): void
    {
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex');
        http_response_code(204);
        try {
            $site = $_SERVER['HTTP_SEC_FETCH_SITE'] ?? '';
            $origin = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
            $host = (string)($_SERVER['HTTP_HOST'] ?? '');
            if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || ($site !== '' && !in_array($site, ['same-origin', 'none'], true))
                || ($origin !== '' && strcasecmp((string)parse_url($origin, PHP_URL_HOST).(($p = parse_url($origin, PHP_URL_PORT)) ? ':'.$p : ''), $host) !== 0)) {
                return;
            }
            $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
            if (WhatsappLeads::isBot($ua) || (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 4096) {
                return;
            }
            $body = (string)file_get_contents('php://input', false, null, 0, 4097);
            $in = strlen($body) <= 4096 ? json_decode($body, true) : null;
            if (!is_array($in) || !Security::rateLimit('wa-click|'.Security::ipHash(), 40, 600)) {
                return;
            }
            (new WhatsappLeads())->record($in, $ua, $this->catalog);
        } catch (\Throwable $e) {
            error_log('[wa-click] '.$e->getMessage());
        }
    }

    private function quoteApi(): void
    {
        $car = $this->catalog->car(is_scalar($_GET['car'] ?? null) ? (int)$_GET['car'] : 0);
        if (!$car) {
            $this->json(['ok' => false, 'message' => 'Unknown car'], 404);

            return;
        }
        $strict = Rental::strict($_GET, $this->catalog);
        $rental = $strict->errors ? Rental::fromArray($_GET, $this->catalog) : $strict;
        $q = $this->pricing->quote($car, $rental);
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex');
        $this->json([
            'ok' => !$strict->errors,
            'errors' => $strict->errors,
            'available' => $this->catalog->isAvailable($car, $rental->from, $rental->to),
            'quote' => $q,
            'fmt' => [
                // THB = the stored/base currency; *_usd = reference amounts derived from THB at the current rate
                'per_day' => View::money($q['per_day']),
                'per_day_old' => $q['per_day_old'] ? View::money($q['per_day_old']) : null,
                'per_day_from' => View::usdFrom($q['per_day']),
                'rent' => View::money($q['rent']),
                'delivery' => View::money($q['delivery']),
                'options' => View::money($q['options']),
                'total' => View::money($q['total']),
                'rent_usd' => View::usd($q['rent']).' USD',
                'delivery_usd' => View::usd($q['delivery']).' USD',
                'options_usd' => View::usd($q['options']).' USD',
                'total_usd' => View::usd($q['total']).' USD',
                'deposit' => View::money($q['deposit']),
                'deposit_usd' => View::usd($q['deposit']).' USD',
                'insurance' => View::money($q['option_prices']['insurance']),
                'child_seat' => View::money($q['option_prices']['child_seat']),
                'sim' => View::money($q['option_prices']['sim']),
            ],
        ]);
    }

    private function legacySend(): void
    {
        // The old AJAX endpoint (cached old pages may still post here). It has no CSRF token, so we cannot accept it.
        $this->json(['status' => false, 'error' => 'Please reload the page and submit the form again.'], 410);
    }

    private function legacyCar(): void
    {
        $car = $this->catalog->car(is_scalar($_GET['car'] ?? null) ? (int)$_GET['car'] : 0);
        if (!$car) {
            $this->redirect(I18n::url('/cars/', 'ru'), 301);

            return;
        }
        $q = $_GET;
        unset($q['car']);
        $this->redirect(I18n::url(Catalog::url($car), 'ru').($q ? '?'.http_build_query($q) : ''), 301);
    }

    // ------------------------------------------------------------------ SEO / AI files

    /** Every indexable page, language-neutral paths. Used by sitemap.xml, llms.txt and the SEO test. */
    public function indexablePaths(): array
    {
        $mtime = static fn (string $f) => @filemtime(APP_ROOT.'/'.$f) ?: time();
        $data = $this->catalog->lastModified();   // latest catalogue change in the admin
        $content = static fn (string $n) => max($mtime('content/en/'.$n.'.php'), $mtime('content/ru/'.$n.'.php'));
        $urls = [
            '/' => max($data, $content('pages')), '/cars/' => $data, '/locations/' => $content('locations'), '/guides/' => $content('guides'),
            '/rental-conditions/' => max($content('pages'), $mtime('data/translate.php')), '/about/' => $content('pages'), '/contact/' => $content('pages'),
            '/booking/' => $mtime('templates/booking.php'),
        ];
        foreach (Facts::COLLECTIONS as $k) {
            if ($this->facts->count($k)) {
                $urls['/cars/'.$k.'/'] = max($data, $content('collections'));
            }
        }
        foreach ($this->catalog->cars() as $car) {
            $urls[Catalog::url($car)] = $data;
        }
        foreach (array_keys(Content::get('locations', 'en')) as $s) {
            $urls['/locations/'.$s.'/'] = max($data, $content('locations'));
        }
        foreach (array_keys(Content::get('guides', 'en')) as $s) {
            $urls['/guides/'.$s.'/'] = $content('guides');
        }

        return $urls;
    }

    /**
     * sitemap.xml — every indexable page in EN + RU with hreflang alternates (en, ru, x-default), real lastmod from data/content
     * file times, and image entries (Google image sitemap extension) for pages whose main image is a car photo.
     * No <priority>/<changefreq>: Google ignores them.
     */
    private function sitemap(): void
    {
        header('Content-Type: application/xml; charset=utf-8');
        header('X-Robots-Tag: noindex');
        $x = static fn (string $u) => htmlspecialchars($u, ENT_XML1);
        $images = $this->sitemapImages();
        echo '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">'."\n";
        foreach ($this->indexablePaths() as $loc => $t) {
            $alts = '';
            foreach (I18n::LOCALES as $l) {
                $alts .= "\n    ".'<xhtml:link rel="alternate" hreflang="'.$l.'" href="'.$x(View::abs(I18n::url($loc, $l))).'"/>';
            }
            $alts .= "\n    ".'<xhtml:link rel="alternate" hreflang="x-default" href="'.$x(View::abs($loc)).'"/>';
            $img = '';
            foreach ($images[$loc] ?? [] as $src) {
                $img .= "\n    <image:image><image:loc>".$x(View::abs($src)).'</image:loc></image:image>';
            }
            foreach (I18n::LOCALES as $l) {
                echo "  <url>\n    <loc>".$x(View::abs(I18n::url($loc, $l))).'</loc>'
                    ."\n    <lastmod>".date('Y-m-d', $t).'</lastmod>'.$alts.$img."\n  </url>\n";
            }
        }
        echo '</urlset>'."\n";
    }

    /** @return array<string, list<string>> language-neutral path => image URLs (descriptive PNG of each car shown as the page's main image) */
    private function sitemapImages(): array
    {
        $img = static fn (array $car) => View::carImagePath($car, 800, 'png') ?? Catalog::imageUrl($car['image']);
        $out = [];
        foreach ($this->catalog->cars() as $car) {
            $out[Catalog::url($car)] = array_merge([$img($car)], array_map([Catalog::class, 'imageUrl'], $car['gallery']));
            $out['/cars/'][] = $img($car);
        }
        foreach (Facts::COLLECTIONS as $k) {
            foreach ($this->facts->cars($k) as $car) {
                $out['/cars/'.$k.'/'][] = $img($car);
            }
        }
        if ($hero = $this->catalog->car(19)) {
            $out['/'] = [$img($hero)];
        }

        return $out;
    }

    /**
     * robots.txt (Google/Bing/Yandex wildcard syntax).
     *  - private areas and the JSON API are not crawled;
     *  - parameter variants of the catalogue, car, collection and booking pages (sorting, dates, places, extras) are not crawled —
     *    they are noindex duplicates of the canonical pages and only waste crawl budget;
     *  - old site URLs (/car.php?car=N, /index.php) stay crawlable so search engines can follow their 301 redirects;
     *  - search engines and AI search/answer crawlers are allowed; AI *training* crawlers follow AI_TRAINING_CRAWLERS=allow|block
     *    (default allow = same as before). See docs/seo/SEO-03 §5.
     */
    private function robots(): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        if (Config::bool('SEO_NOINDEX')) {
            echo "# Staging: not for indexing\nUser-agent: *\nDisallow: /\n";

            return;
        }
        $rules = ['/admin/', '/api/'];
        foreach (['', '/ru'] as $p) {
            $rules[] = $p.'/booking/?';
            $rules[] = $p.'/cars/*?';
        }
        $out = "# Nightdestiny Car Rental — ".View::abs('/')."\n# Sitemap with all pages (EN + RU) and car images below.\n\nUser-agent: *\n";
        foreach ($rules as $r) {
            $out .= "Disallow: $r\n";
        }
        $out .= "Allow: /\n";
        if (strtolower(Config::get('AI_TRAINING_CRAWLERS', 'allow')) === 'block') {
            // Model-training crawlers only. Search/answer bots (Googlebot, Bingbot, YandexBot, OAI-SearchBot, ChatGPT-User,
            // PerplexityBot, Claude-SearchBot) keep the default rules above.
            $out .= "\n# AI model training opt-out (AI_TRAINING_CRAWLERS=block)\n";
            foreach (['GPTBot', 'Google-Extended', 'ClaudeBot', 'CCBot', 'Applebot-Extended', 'Meta-ExternalAgent', 'Bytespider'] as $bot) {
                $out .= "User-agent: $bot\n";
            }
            $out .= "Disallow: /\n";
        }
        echo $out."\nSitemap: ".View::abs('/sitemap.xml')."\n";
    }

    /** llms.txt (https://llmstxt.org): concise, factual map of the site for AI assistants. Not a ranking factor. */
    private function llms(): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        header('X-Robots-Tag: noindex');
        $f = $this->facts;
        $abs = static fn (string $p, string $l = 'en') => View::abs(I18n::url($p, $l));
        $o = "# ".Business::BRAND."\n\n";
        $o .= "> Self-drive car rental in Phuket, Thailand, operated by ".Business::LEGAL_NAME.". ".$f->carCount()." automatic cars (sedans, crossovers, SUVs, a pickup, minivans and premium BMW/Mercedes) "
            ."delivered to Phuket Airport and ".($f->regionCount() - 1)." other areas of the island. Online booking requests; a manager confirms availability. Website in English and Russian.\n\n";
        $o .= "Key facts (generated from the live tariff on ".date('Y-m-d')."):\n\n";
        $o .= "- Prices: from ".$f->from()." to ".$f->maxFrom()." per day (current season, discounts included); the price depends on the car and season.\n";
        $o .= "- Delivery and return: ".$f->minFee()."–".$f->maxFee()." each way depending on the area; Phuket Airport ".$f->fee(1).".\n";
        $o .= "- Refundable deposit: ".$f->depositMin()."–".$f->depositMax()." depending on the car. Minimum rental: ".$f->minDays()." days.\n";
        $o .= "- Included: first-class insurance, unlimited mileage, travel beyond Phuket allowed, 24/7 roadside assistance, additional driver. Extended insurance: ".$f->insurancePct()."% of the rental price.\n";
        $o .= "- Driver: age 23–65, 3+ years of driving experience, valid licence category B (international or national) and passport.\n";
        $o .= "- Contact: phone/WhatsApp ".Business::PHONE_DISPLAY.", Telegram @simplemice, office in ".Business::addressLine().", open daily ".View::HOURS.".\n\n";
        $o .= "## Cars\n\n- [All cars with prices]({$abs('/cars/')})\n";
        foreach (Facts::COLLECTIONS as $k) {
            if ($c = Content::item('collections', $k)) {
                $o .= "- [".$c['h1']."]({$abs('/cars/'.$k.'/')}): ".$f->count($k).($f->count($k) === 1 ? " car" : " cars").", from ".$f->from($k)."/day\n";
            }
        }
        $o .= "\n## Locations (delivery areas)\n\n- [All delivery areas and fees]({$abs('/locations/')})\n";
        foreach (Content::get('locations', 'en') as $s => $l) {
            $o .= "- [".$l['h1']."]({$abs('/locations/'.$s.'/')})\n";
        }
        $o .= "\n## Guides\n\n";
        foreach (Content::get('guides', 'en') as $s => $g) {
            $o .= "- [".$g['h1']."]({$abs('/guides/'.$s.'/')}): ".$g['description']."\n";
        }
        $o .= "\n## Company\n\n- [Rental conditions]({$abs('/rental-conditions/')})\n- [About]({$abs('/about/')})\n- [Contact]({$abs('/contact/')})\n- [Booking request]({$abs('/booking/')})\n";
        $o .= "\n## Optional\n\n- [Russian version]({$abs('/', 'ru')})\n- [Sitemap](".View::abs('/sitemap.xml').")\n";
        echo $o;
    }

    // ------------------------------------------------------------------ helpers

    private function notFound(): void
    {
        http_response_code(404);
        $this->html('404', ['seo' => ['title' => __('seo.404'), 'robots' => 'noindex, follow']]);
    }

    private function html(string $template, array $vars): void
    {
        if (!headers_sent()) {
            header('Content-Type: text/html; charset=utf-8');
        }
        if (Config::bool('SEO_NOINDEX')) {
            $vars['seo']['robots'] = 'noindex, nofollow';
        }
        View::$waCar = is_array($vars['car'] ?? null) && !empty($vars['car']['name']) ? (string)$vars['car']['name'] : null;
        echo View::render($template, $vars + ['path' => $this->path, 'qs' => self::qs()]);
        View::$waCar = null;
    }

    private function json(array $data, int $code = 200): void
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function redirect(string $to, int $code = 302): void
    {
        header('Location: '.$to, true, $code);
    }

    private static function qs(): string
    {
        $q = (string)parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_QUERY);

        return $q !== '' ? '?'.$q : '';
    }

    /** @return array{csrf:string, ts:string, idem:string} */
    private function formTokens(): array
    {
        return ['csrf' => Security::csrfToken(), 'ts' => Security::formStamp(), 'idem' => bin2hex(random_bytes(16))];
    }

    /** @return array<int,array> quotes keyed by car id */
    private function quotes(array $cars, Rental $rental): array
    {
        $out = [];
        foreach ($cars as $c) {
            $out[$c['id']] = $this->pricing->quote($c, $rental);
        }

        return $out;
    }

    /** "From" price = discounted per-day price for a default rental starting tomorrow (current season). */
    private function fromPrice(array $car): float
    {
        static $cache = [];

        return $cache[$car['id']] ??= $this->pricing->quote($car, Rental::defaults($this->catalog))['per_day'];
    }

    private function collectionCover(string $key, array $list): array
    {
        $prefer = ['sedan' => 1, 'crossover' => 11, 'suv' => 10, 'pickup' => 14, 'minivan' => 13, 'family' => 8, 'premium' => 19];

        return $list[$prefer[$key] ?? 0] ?? reset($list);
    }
}
