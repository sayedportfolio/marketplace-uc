<?php
require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$kernel = $app->make('Illuminate\Contracts\Http\Kernel');
$response = $kernel->handle(
    $request = Illuminate\Http\Request::capture()
);

echo "APP_URL: " . config('app.url') . "<br>";
echo "Generated URL: " . url('/api/admin/providers') . "<br>";
echo "Current URL: " . $request->url() . "<br>";
echo "Full URL: " . $request->fullUrl() . "<br>";
?>
<script>
console.log('Test URL from PHP:', '<?php echo url('/api/admin/providers'); ?>');
</script>
