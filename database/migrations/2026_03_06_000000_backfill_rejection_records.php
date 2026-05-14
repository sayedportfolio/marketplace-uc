<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\EProvider;
use App\Models\ProviderRejection;
use App\Models\User;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Get all rejected providers that don't have rejection records
        $rejectedProviders = EProvider::where('accepted', 'rejected')
            ->whereDoesntHave('rejections')
            ->get();

        // Get first admin user as default rejector
        $admin = User::whereHas('roles', function($q) {
            $q->where('name', 'admin');
        })->first();

        if (!$admin) {
            $admin = User::first();
        }

        if ($admin) {
            foreach ($rejectedProviders as $provider) {
                ProviderRejection::create([
                    'provider_id' => $provider->id,
                    'rejected_by_user_id' => $admin->id,
                    'rejection_reason' => $provider->rejection_reason ?? 'Historical rejection - reason not recorded',
                    'rejected_at' => $provider->updated_at ?? now(),
                    'status' => 'pending',
                ]);
            }

            echo "Backfilled " . $rejectedProviders->count() . " rejection records\n";
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // Delete backfilled records (those with historical rejection reason)
        ProviderRejection::where('rejection_reason', 'like', 'Historical rejection%')->delete();
    }
};
