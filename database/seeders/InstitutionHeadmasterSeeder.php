<?php

   namespace Database\Seeders;

   use App\Models\AcademicYear;
   use App\Models\Institution;
   use App\Models\InstitutionHeadmaster;
   use Illuminate\Database\Seeder;

   class InstitutionHeadmasterSeeder extends Seeder
   {
      public function run(): void {
         $academicYear = AcademicYear::where('active', true)->first();
         if(!$academicYear){
            return;
         }
         $institutions = Institution::all();
         foreach($institutions as $institution) {
            InstitutionHeadmaster::updateOrCreate(
               [
                  'institution_npsn' => $institution->npsn,
                  'academic_year_id' => $academicYear->id, // ULID string
               ],
               [
                  'name' => 'Kepala ' . $institution->name,
                  'nip'  => '19700101200001100' . rand(1, 9),
               ]
            );
         }
      }
   }