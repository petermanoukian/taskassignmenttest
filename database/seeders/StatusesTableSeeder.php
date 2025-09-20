<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class StatusesTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {

        $statuses = [
            ['name' => 'Pending'],
            ['name' => 'Started'],
            ['name' => 'Paused'],
            ['name' => 'Progressed'],
            ['name' => 'Delayed'],
            ['name' => 'Done'],
        ];


        DB::table('statuses')->insert($statuses);
    }
}