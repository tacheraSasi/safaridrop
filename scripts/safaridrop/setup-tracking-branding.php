<?php
/**
 * SafariDrop: brand the public tracking page (accent, name, support contacts,
 * powered-by off) and mint a personal access token for the company owner for
 * local internal-API tests (e.g. POST /int/v1/service-quotes/preliminary).
 *
 * Run inside the API container (see setup-parcel-flow.php for the pattern).
 */

use Fleetbase\FleetOps\Support\TrackingPage\TrackingPageConfig;
use Fleetbase\Models\ApiCredential;
use Fleetbase\Models\Company;
use Fleetbase\Models\Setting;
use Fleetbase\Models\User;
use Illuminate\Contracts\Console\Kernel;

$appPath = getenv('FLEETBASE_APP_PATH') ?: (is_dir('/fleetbase/api') ? '/fleetbase/api' : __DIR__ . '/../../api');
require $appPath . '/vendor/autoload.php';
$app = require $appPath . '/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$company = Company::first();
if (!$company) {
    fwrite(STDERR, "No company found - complete console onboarding first.\n");
    exit(1);
}

session(['company' => $company->uuid]);

$config = TrackingPageConfig::sanitize([
    'branding' => [
        'display_name'  => 'SafariDrop',
        'accent'        => '#D61F26',
        'support_phone' => '+255 770 812 032',
        'website'       => 'https://www.instagram.com/safaridroptz/',
        'powered_by'    => false,
        'theme'         => 'light',
        'default_locale' => 'en-us',
    ],
], [], $company->name);

Setting::configureCompany(TrackingPageConfig::SETTING_KEY, $config);
echo "Tracking page branding saved: accent={$config['branding']['accent']} powered_by=" . ($config['branding']['powered_by'] ? 'on' : 'off') . "\n";

$owner = User::where('uuid', $company->owner_uuid)->first()
    ?? User::where('company_uuid', $company->uuid)->first();

if ($owner) {
    $token = $owner->createToken('safaridrop-local-test')->plainTextToken;
    echo "OWNER_PAT={$token}\n";
    echo "OWNER_EMAIL={$owner->email}\n";
} else {
    echo "No owner user found to mint a PAT.\n";
}

$credential = ApiCredential::firstOrCreate(
    ['company_uuid' => $company->uuid, 'name' => 'SafariDrop Local Test Key'],
    ['user_uuid' => $owner?->uuid, 'test_mode' => false]
);
echo 'API_KEY=' . $credential->fresh()->key . "\n";
echo "TRACKING_BRANDING_DONE\n";
