<?php

namespace Database\Seeders;

use App\Models\RsbsaFarmer;
use Illuminate\Database\Seeder;

class DemoRsbsaFarmerSeeder extends Seeder
{
    public function run(): void
    {
        $names = [
            'Juan Demo Dela Cruz', 'Maria Demo Santos', 'Jose Demo Reyes',
            'Ana Demo Garcia', 'Pedro Demo Ramos', 'Rosa Demo Mendoza',
            'Luis Demo Flores', 'Elena Demo Cruz', 'Marco Demo Torres',
            'Lina Demo Navarro', 'Ramon Demo Bautista', 'Celia Demo Rivera',
            'Paolo Demo Aquino', 'Luz Demo Castillo', 'Diego Demo Villanueva',
            'Mila Demo Gonzales', 'Mario Demo Lopez', 'Teresa Demo Mercado',
            'Carlos Demo Perez', 'Nina Demo Valdez',
        ];

        $barangays = ['Gate', 'Danao', 'Inararan', 'Butag', 'San Vicente'];
        $crops = ['Rice', 'Corn', 'Vegetables', 'Fruits', 'Coconut'];

        foreach ($names as $index => $name) {
            $number = sprintf('RSBSA-DEMO-%04d', $index + 1);

            RsbsaFarmer::firstOrCreate(['rsbsa_number' => $number], [
                'full_name' => $name,
                'address' => 'Purok '.(5 + $index % 4),
                'barangay' => $barangays[$index % count($barangays)],
                'birthdate' => sprintf('%04d-01-15', 1990 - $index),
                'crop_type' => $crops[$index % count($crops)],
                'land_size' => 1.25 + $index * 0.25,
            ]);
        }

        $riceAndCornNames = [
            'Rice' => [
                'Rogelio Ramos Villareal',
                'Maribel Flores Alvarado',
                'Ernesto Cruz Salcedo',
                'Lucia Reyes Manalo',
                'Danilo Aquino Mercado',
                'Carmen Torres Villanueva',
                'Roberto Garcia Dela Peña',
                'Evelyn Bautista Navarro',
                'Felix Santos Macaraeg',
                'Teresa Lim Hernandez',
            ],
            'Corn' => [
                'Alfredo Mendoza Caballero',
                'Lourdes Morales Soriano',
                'Bernardo Castillo Roldan',
                'Rosalia Dizon Samonte',
                'Nestor Valdez Evangelista',
                'Elena Ramos Santiago',
                'Eduardo Perez Galang',
                'Milagros Lopez De Guzman',
                'Vicente Rosario Tolentino',
                'Gloria Rivera Estrella',
            ],
        ];

        foreach ($riceAndCornNames as $crop => $fullNames) {
            foreach ($fullNames as $index => $fullName) {
                $sequence = $index + 1;
                $number = sprintf('RSBSA-DEMO-%s-%04d', strtoupper($crop), $sequence);
                $record = RsbsaFarmer::firstOrCreate(['rsbsa_number' => $number], [
                    'full_name' => $fullName,
                    'address' => 'Purok '.(1 + $index % 4),
                    'barangay' => $barangays[$index % count($barangays)],
                    'birthdate' => sprintf('%04d-01-15', 1990 - $sequence),
                    'crop_type' => $crop,
                    'land_size' => 1 + $index * 0.25,
                ]);

                if ($record->full_name === sprintf('Demo %s Farmer %02d', $crop, $sequence)) {
                    $record->update(['full_name' => $fullName]);
                }
            }
        }
    }
}
