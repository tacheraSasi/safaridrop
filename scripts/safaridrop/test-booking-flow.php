<?php
/**
 * SafariDrop E2E test: staff-style booking creation + full lifecycle walk.
 *
 * Mirrors CustomerController::createOrder's payload/order construction
 * (the same code path the console uses), then walks the parcel through
 * every industry-standard status and verifies tracking statuses sync.
 * Also mints/prints a local API key for HTTP preliminary-quote tests.
 *
 * Run inside the API container (see setup-parcel-flow.php for the pattern).
 */

use Fleetbase\FleetOps\Models\Order;
use Fleetbase\FleetOps\Models\OrderConfig;
use Fleetbase\FleetOps\Models\Payload;
use Fleetbase\FleetOps\Models\Place;
use Fleetbase\FleetOps\Models\TrackingStatus;
use Fleetbase\Models\ApiCredential;
use Fleetbase\Models\Company;
use Fleetbase\Models\User;
use Illuminate\Contracts\Console\Kernel;

$appPath = getenv('FLEETBASE_APP_PATH') ?: (is_dir('/fleetbase/api') ? '/fleetbase/api' : __DIR__ . '/../../api');
require $appPath . '/vendor/autoload.php';
$app = require $appPath . '/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$company = Company::first();
$config  = OrderConfig::where('company_uuid', $company->uuid)->where('key', 'parcel-delivery')->first();
$pickup  = Place::where('company_uuid', $company->uuid)->where('name', 'SafariDrop Drop-off — Dar es Salaam')->first();
$dropoff = Place::where('company_uuid', $company->uuid)->where('name', 'Dodoma')->first();
if (!$company || !$config || !$pickup || !$dropoff) {
    fwrite(STDERR, "Prerequisites missing - run setup-parcel-flow.php first.\n");
    exit(1);
}

// --- Build payload exactly like CustomerController::buildPayloadFromInput ---
$payload               = new Payload();
$payload->company_uuid = $company->uuid;
$payload->setPickup($pickup, [
    'callback' => function ($pickup, $payload) {
        $payload->setCurrentWaypoint($pickup);
    },
]);
$payload->setDropoff($dropoff);
$payload->save();
$payload->setWaypoints([]);
$payload->setEntities([
    [
        'type'        => 'parcel',
        'name'        => 'Test parcel — clothes',
        'description' => 'Folded clothes (SafariDrop E2E test booking)',
        'weight'      => 5,
        'weight_unit' => 'kg',
    ],
]);

// --- Create order exactly like CustomerController::createOrderRecord ---
$order = Order::create([
    'company_uuid'      => $company->uuid,
    'payload_uuid'      => $payload->uuid,
    'order_config_uuid' => $config->uuid,
    'type'              => $config->key,
    'status'            => $config->getInitialStatusCode(),
    'scheduled_at'      => now()->addHour(),
    'notes'             => 'SafariDrop E2E test booking — Dar es Salaam to Dodoma, 5 kg parcel',
]);

$order->loadMissing('trackingNumber');
$tn = $order->trackingNumber;
echo "ORDER public_id={$order->public_id} status={$order->status}\n";
echo 'TRACKING_NUMBER=' . ($tn?->tracking_number ?? 'NONE') . "\n";

// --- Walk the industry lifecycle, verifying tracking sync each step ---
// Proper transition (mirrors HandleOrderDispatched): setStatus + createActivity
// with the OrderConfig's Flow Activity for the target code.
foreach (['received', 'sorted', 'dispatched', 'in_transit', 'arrived', 'out_for_delivery', 'delivered'] as $code) {
    $activity = $config->getActivityByCode($code);
    $order->setStatus($code);
    $order->save();
    if ($activity && $tn) {
        $order->createActivity($activity, $pickup->location);
    }
    $latest = $tn ? TrackingStatus::where('tracking_number_uuid', $tn->uuid)->orderByDesc('created_at')->first() : null;
    echo "TRANSITION to {$code}: order_status={$order->status} latest_tracking_code=" . ($latest?->code ?? 'NONE') . " tracking_events=" . ($tn ? TrackingStatus::where('tracking_number_uuid', $tn->uuid)->count() : 0) . "\n";
}

// --- Mint (idempotent) local API key for HTTP preliminary-quote tests ---
$owner = User::where('uuid', $company->owner_uuid)->first() ?? User::where('company_uuid', $company->uuid)->first();
$credential = ApiCredential::firstOrCreate(
    ['company_uuid' => $company->uuid, 'name' => 'SafariDrop Local Test Key'],
    ['user_uuid' => $owner?->uuid, 'test_mode' => false]
);
echo 'API_KEY=' . $credential->fresh()->key . "\n";
echo 'COMPANY_PUBLIC_ID=' . $company->public_id . "\n";
echo "TEST_DONE order={$order->uuid}\n";
