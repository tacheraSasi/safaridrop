<?php
/**
 * SafariDrop industry-standard parcel setup (idempotent).
 *
 * Creates, for the first (onboarded) company:
 *  - a custom "Parcel Delivery" OrderConfig with an industry-standard
 *    scan-event lifecycle (booked -> received -> sorted -> dispatched ->
 *    in_transit -> arrived -> out_for_delivery -> delivered, with
 *    cancelled / delivery_failed / returned exceptions),
 *  - Places for the Dar es Salaam drop-off point and destination offices,
 *  - Corridor ServiceAreas for Dar-Dodoma, Dar-Moshi, Dar-Moshi-Arusha,
 *  - ServiceRates (algorithm method: route base fee + per-kg charge with a
 *    1 kg minimum) per corridor, currency TZS.
 *
 * PRICES ARE PLACEHOLDERS chosen to make quotes computable end-to-end.
 * Replace base_fee / per-kg values in Admin before any customer use.
 *
 * Run inside the running API container (local source is not executed by the
 * prebuilt image):
 *   docker cp scripts/safaridrop/setup-parcel-flow.php \
 *     safaridrop-application-1:/tmp/setup-parcel-flow.php
 *   docker compose exec -T application php /tmp/setup-parcel-flow.php
 */

use Fleetbase\FleetOps\Models\Entity;
use Fleetbase\FleetOps\Models\OrderConfig;
use Fleetbase\FleetOps\Models\Place;
use Fleetbase\FleetOps\Models\ServiceArea;
use Fleetbase\FleetOps\Models\ServiceRate;
use Fleetbase\LaravelMysqlSpatial\Types\LineString;
use Fleetbase\LaravelMysqlSpatial\Types\MultiPolygon;
use Fleetbase\LaravelMysqlSpatial\Types\Point as SpatialPoint;
use Fleetbase\LaravelMysqlSpatial\Types\Polygon;
use Fleetbase\Models\Company;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Str;

$appPath = getenv('FLEETBASE_APP_PATH') ?: (is_dir('/fleetbase/api') ? '/fleetbase/api' : __DIR__ . '/../../api');
require $appPath . '/vendor/autoload.php';
$app = require $appPath . '/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$company = Company::first();
if (!$company) {
    fwrite(STDERR, "No company found - complete console onboarding first.\n");
    exit(1);
}
echo "Company: {$company->name} ({$company->uuid})\n";

// ---------------------------------------------------------------------------
// 1. Custom OrderConfig: industry-standard parcel scan lifecycle
// ---------------------------------------------------------------------------
$activity = function (string $code, string $status, string $details, array $next, string $color, int $sequence, bool $complete = false) {
    return [
        'key'         => $code,
        'code'        => $code,
        'color'       => $color,
        'logic'       => [],
        'events'      => [],
        'status'      => $status,
        'actions'     => [],
        'details'     => $details,
        'options'     => [],
        'complete'    => $complete,
        'entities'    => [],
        'sequence'    => $sequence,
        'activities'  => $next,
        'internalId'  => (string) Str::uuid(),
        'pod_method'  => 'scan',
        'require_pod' => false,
    ];
};

$flow = [
    'booked'           => $activity('booked', 'Booking received', 'Booking created and shipping label generated. Awaiting parcel drop-off.', ['received', 'cancelled'], '#D61F26', 1),
    'received'         => $activity('received', 'Received at drop-off', 'Parcel handed in; contents, condition and weight verified by staff.', ['sorted', 'cancelled'], '#B61A20', 2),
    'sorted'           => $activity('sorted', 'Ready for dispatch', 'Parcel labelled, bagged by destination and staged for dispatch.', ['dispatched', 'cancelled'], '#96161B', 3),
    'dispatched'       => $activity('dispatched', 'Dispatched', 'Parcel departed the origin facility on booked transport.', ['in_transit'], '#761115', 4),
    'in_transit'       => $activity('in_transit', 'In transit', 'Parcel is on the linehaul between facilities.', ['arrived'], '#510C0E', 5),
    'arrived'          => $activity('arrived', 'Arrived at destination', 'Parcel arrived at the destination facility.', ['out_for_delivery', 'delivered'], '#374151', 6),
    'out_for_delivery' => $activity('out_for_delivery', 'Out for delivery', 'Parcel is with a courier for final delivery to the recipient.', ['delivered', 'delivery_failed'], '#1F2937', 7),
    'delivered'        => $activity('delivered', 'Delivered', 'Parcel handed to the recipient.', [], '#16A34A', 8, true),
    'delivery_failed'  => $activity('delivery_failed', 'Delivery failed', 'Recipient unavailable or address issue; retry delivery or return to origin.', ['out_for_delivery', 'returned'], '#D97706', 9),
    'returned'         => $activity('returned', 'Returned to origin', 'Parcel returned to the origin facility for re-dispatch or collection.', ['sorted', 'cancelled'], '#6B7280', 10),
    'cancelled'        => $activity('cancelled', 'Cancelled', 'Booking cancelled or rejected before dispatch.', [], '#6B7280', 11),
];

$namespace = Str::slug($company->name) . ':order-config:parcel-delivery';
$orderConfig = OrderConfig::updateOrCreate(
    ['company_uuid' => $company->uuid, 'namespace' => $namespace],
    [
        'company_uuid' => $company->uuid,
        'name'         => 'Parcel Delivery',
        'key'          => 'parcel-delivery',
        'namespace'    => $namespace,
        'description'  => 'SafariDrop industry-standard parcel lifecycle: booked -> received at drop-off -> sorted -> dispatched -> in transit -> arrived -> out for delivery -> delivered, with cancelled/delivery_failed/returned exceptions.',
        'status'       => 'private',
        'version'      => '1.0.0',
        'core_service' => 0,
        'tags'         => ['parcel', 'safaridrop'],
        'entities'     => [],
        'meta'         => [
            'lifecycle' => [
                'initial'            => 'booked',
                'completed'          => 'delivered',
                'canceled'           => 'cancelled',
                'terminal'           => ['delivered', 'cancelled'],
                'strict_transitions' => true,
            ],
        ],
        'policies' => [
            'customer' => [
                'ordering'     => ['payment_methods' => ['cash', 'mpesa', 'bank'], 'require_quote' => true],
                'cancellation' => ['enabled' => true, 'allowed_until' => 'dispatched'],
            ],
        ],
        'triggers' => [],
        'flow'     => $flow,
    ]
);
echo "OrderConfig: {$orderConfig->name} key={$orderConfig->key} uuid={$orderConfig->uuid}\n";

// ---------------------------------------------------------------------------
// 2. Places (drop-off point + destination offices)
// ---------------------------------------------------------------------------
$placeData = [
    // name, street1, city, lat, lng, type
    ['SafariDrop Drop-off — Dar es Salaam', '84 Dar es Salaam 14115', 'Dar es Salaam', -6.7924, 39.2833, 'business'],
    ['Dar es Salaam', 'Dar es Salaam', 'Dar es Salaam', -6.7924, 39.2833, 'business'],
    ['Dodoma', 'Dodoma (destination office address TBD)', 'Dodoma', -6.1731, 35.7419, 'business'],
    ['Moshi', 'Moshi (destination office address TBD)', 'Moshi', -3.3350, 37.3402, 'business'],
    ['Arusha', 'Arusha (destination office address TBD)', 'Arusha', -3.3869, 36.6830, 'business'],
];
$places = [];
foreach ($placeData as [$name, $street1, $city, $lat, $lng, $type]) {
    $places[$name] = Place::updateOrCreate(
        ['company_uuid' => $company->uuid, 'name' => $name],
        [
            'company_uuid' => $company->uuid,
            'name'         => $name,
            'type'         => $type,
            'street1'      => $street1,
            'city'         => $city,
            'country'      => 'TZ',
            'phone'        => '+255770812032',
            'location'     => new SpatialPoint($lat, $lng),
        ]
    );
    echo "Place: {$name} ({$places[$name]->uuid})\n";
}

// ---------------------------------------------------------------------------
// 3. Corridor ServiceAreas + algorithm ServiceRates (PLACEHOLDER prices)
// ---------------------------------------------------------------------------
$rectangle = function (float $minLat, float $minLng, float $maxLat, float $maxLng): MultiPolygon {
    return new MultiPolygon([
        new Polygon([
            new LineString([
                new SpatialPoint($minLat, $minLng),
                new SpatialPoint($minLat, $maxLng),
                new SpatialPoint($maxLat, $maxLng),
                new SpatialPoint($maxLat, $minLng),
                new SpatialPoint($minLat, $minLng),
            ]),
        ]),
    ]);
};

$routes = [
    [
        'area'   => 'Dar es Salaam – Dodoma corridor',
        'border' => $rectangle(-7.4, 35.2, -5.5, 39.8),
        'rate'   => 'Parcel Delivery — Dar es Salaam to Dodoma',
        'base'   => 2000,
        'perkg'  => 1200,
        'days'   => 1,
    ],
    [
        'area'   => 'Dar es Salaam – Moshi corridor',
        'border' => $rectangle(-7.4, 36.9, -2.8, 39.8),
        'rate'   => 'Parcel Delivery — Dar es Salaam to Moshi',
        'base'   => 2500,
        'perkg'  => 1500,
        'days'   => 1,
    ],
    [
        'area'   => 'Dar es Salaam – Moshi – Arusha corridor',
        'border' => $rectangle(-7.4, 36.2, -2.8, 39.8),
        'rate'   => 'Parcel Delivery — Dar es Salaam to Arusha via Moshi',
        'base'   => 3000,
        'perkg'  => 1800,
        'days'   => 2,
    ],
];

$rates = [];
foreach ($routes as $route) {
    $area = ServiceArea::updateOrCreate(
        ['company_uuid' => $company->uuid, 'name' => $route['area']],
        [
            'company_uuid'  => $company->uuid,
            'name'          => $route['area'],
            'type'          => 'corridor',
            'border'        => $route['border'],
            'color'         => '#D61F26',
            'stroke_color'  => '#96161B',
            'status'        => 'active',
            'country'       => 'TZ',
        ]
    );

    $rates[$route['rate']] = ServiceRate::updateOrCreate(
        ['company_uuid' => $company->uuid, 'service_name' => $route['rate']],
        [
            'company_uuid'              => $company->uuid,
            'service_area_uuid'         => $area->uuid,
            'order_config_uuid'         => $orderConfig->uuid,
            'service_name'              => $route['rate'],
            'service_type'              => 'parcel_delivery',
            'base_fee'                  => $route['base'],
            'algorithm'                 => 'max(1, {weight_kg}) * ' . $route['perkg'],
            'rate_calculation_method'   => 'algo',
            'currency'                  => 'TZS',
            'estimated_days'            => $route['days'],
        ]
    );
    echo "ServiceArea: {$area->name} ({$area->uuid})\n";
    echo "ServiceRate: {$route['rate']} base={$route['base']} perkg={$route['perkg']} ({$rates[$route['rate']]->uuid})\n";
}

// ---------------------------------------------------------------------------
// 4. Self-tests: corridor containment + quotes
// ---------------------------------------------------------------------------
$dropoff = $places['SafariDrop Drop-off — Dar es Salaam'];
$servicable = fn (Place $to) => ServiceRate::getServicableForPlaces(
    [$dropoff, $to],
    'parcel_delivery',
    'TZS',
    fn ($q) => $q->where('company_uuid', $company->uuid)
);

foreach (['Dodoma', 'Moshi', 'Arusha'] as $city) {
    $names = collect($servicable($places[$city]))->pluck('service_name')->all();
    echo "Dar -> {$city} servicable rates: " . implode(' | ', $names) . "\n";
}

$quoteFor = function (ServiceRate $rate, Place $from, Place $to, float $kg) {
    $entity = (new Entity())->forceFill(['type' => 'parcel', 'weight' => $kg, 'weight_unit' => 'kg']);
    [$total, $lines] = $rate->quoteFromPreliminaryData([$entity], [$from, $to], 0, 0);
    return [$total, $lines->pluck('details')->all()];
};

echo "Quote Dar->Dodoma 5kg: " . json_encode($quoteFor($rates['Parcel Delivery — Dar es Salaam to Dodoma'], $dropoff, $places['Dodoma'], 5)) . "\n";
echo "Quote Dar->Dodoma 0.5kg (1kg min): " . json_encode($quoteFor($rates['Parcel Delivery — Dar es Salaam to Dodoma'], $dropoff, $places['Dodoma'], 0.5)) . "\n";
echo "Quote Dar->Arusha 10kg: " . json_encode($quoteFor($rates['Parcel Delivery — Dar es Salaam to Arusha via Moshi'], $dropoff, $places['Arusha'], 10)) . "\n";

echo "SETUP_DONE config={$orderConfig->uuid}\n";
