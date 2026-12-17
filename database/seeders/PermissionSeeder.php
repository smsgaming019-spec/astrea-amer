<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('astrea.permissions') as $p) {
            Permission::updateOrCreate(['key' => $p['key']], [
                'group' => $p['group'], 'label_en' => $p['en'], 'label_ar' => $p['ar'],
            ]);
        }
    }
}
