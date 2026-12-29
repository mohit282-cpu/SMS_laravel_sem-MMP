<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ClassTypesTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $data = [
            ['name' => 'Diploma in Information Technology', 'code' => 'DIT'],
            ['name' => 'Diploma in Computer Engineering', 'code' => 'DCOM'],
            ['name' => 'Diploma in Civil Engineering', 'code' => 'DCE'],
            ['name' => 'Diploma in Electrical Engineering', 'code' => 'DEE'],
            ['name' => 'Diploma in Mechanical Engineering', 'code' => 'DME'],
            ['name' => 'Diploma in Electronics Engineering', 'code' => 'DELEX'],
        ];

        foreach ($data as $row) {
            DB::table('class_types')->updateOrInsert(['code' => $row['code']], $row);
        }

    }
}
