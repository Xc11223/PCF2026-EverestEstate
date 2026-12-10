<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('property_tours')
            ->whereIn('external_url', [
                'https://my.matterport.com/show/?m=Zh14WDtkjdC&play=1',
                'https://my.matterport.com/show/?m=roWLLMMmPL8&play=1',
                'https://my.matterport.com/show/?m=SZSV6vjcf4L&play=1',
            ])
            ->delete();
    }

    public function down(): void
    {
        // Removed demo links cannot be restored as valid property tours.
    }
};
