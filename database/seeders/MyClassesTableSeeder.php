<?php
namespace Database\Seeders;

use App\Models\ClassType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;


class MyClassesTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $classTypes = ClassType::whereIn('code', ['DIT', 'DCOM', 'DCE', 'DEE', 'DME', 'DELEX'])
            ->pluck('id', 'code');

        if ($classTypes->isEmpty()) {
            $classTypes = ClassType::pluck('id', 'code');
        }

        $semesters = [
            'Semester I',
            'Semester II',
            'Semester III',
            'Semester IV',
            'Semester V',
            'Semester VI',
        ];

        foreach ($classTypes as $code => $classTypeId) {
            foreach ($semesters as $sem) {
                $name = $code . ' ' . $sem;
                DB::table('my_classes')->updateOrInsert(
                    ['name' => $name],
                    ['class_type_id' => $classTypeId]
                );
            }
        }
    }
}
