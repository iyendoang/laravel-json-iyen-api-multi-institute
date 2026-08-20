<?php

   namespace Database\Seeders;

   use App\Models\InstitutionLevel;
   use Illuminate\Database\Seeder;

   class InstitutionLevelSeeder extends Seeder
   {
      public function run(): void {
         $levels = [
            ['code' => 'SD', 'name' => 'Sekolah Dasar', 'ministry' => 'kemendikbud'],
            ['code' => 'SMP', 'name' => 'Sekolah Menengah Pertama', 'ministry' => 'kemendikbud'],
            ['code' => 'SMA', 'name' => 'Sekolah Menengah Atas', 'ministry' => 'kemendikbud'],
            ['code' => 'SMK', 'name' => 'Sekolah Menengah Kejuruan', 'ministry' => 'kemendikbud'],
            ['code' => 'MI', 'name' => 'Madrasah Ibtidaiyah', 'ministry' => 'kemenag'],
            ['code' => 'MTs', 'name' => 'Madrasah Tsanawiyah', 'ministry' => 'kemenag'],
            ['code' => 'MA', 'name' => 'Madrasah Aliyah', 'ministry' => 'kemenag'],
         ];
         foreach($levels as $level) {
            InstitutionLevel::updateOrCreate(
            // First parameter: attributes to search by
               ['code' => $level['code']],
               // Second parameter: values to update or create with
               [
                  'name'     => $level['name'],
                  'ministry' => $level['ministry'],
               ]
            );
         }
      }
   }