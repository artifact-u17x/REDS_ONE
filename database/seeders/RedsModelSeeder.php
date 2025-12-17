<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\RedsModel;

class RedsModelSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $redsModel = RedsModel::firstOrCreate(
            ['id' => 1],
            [
                'id' => 1, 
                'name' => 'Sparrow Suitability',
                'engine' => 'R',
                'main_script' => 'sparrow_suitability.R',
            ]
        );

        $redsModel = RedsModel::firstOrCreate(
            ['id' => 2],
            [
                'name' => 'Human Life Saved',
                'engine' => 'PHP',
                'main_script' => '',
            ]
        );

        $redsModel = RedsModel::firstOrCreate(
            ['id' => 3],
            [
                'name' => 'REDS Model Builder',
                'engine' => 'Shell',
                'main_script' => '',
            ]
        );
    }
}
