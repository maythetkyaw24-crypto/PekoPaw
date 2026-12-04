<?php

namespace Database\Seeders;

use App\Models\AnimalCategory;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Service;
use App\Models\SpaPackage;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Peko Paw demo catalogue + accounts (password for every account: "Peko@2026").
 * For a full demo history (orders, bookings, payments, notifications) import database/pet_paradise.sql instead.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ---------------------------------------------------------- accounts (two roles: admin, user)
        $password = 'Peko@2026';   // strong demo password (upper + lower case, number, symbol)
        User::create(['name' => 'Admin', 'email' => 'admin@pekopaw.test', 'password' => $password, 'role' => 'admin', 'phone' => '09111111111']);
        $customer = User::create(['name' => 'Saw Demo', 'email' => 'customer@pekopaw.test', 'password' => $password, 'role' => 'user', 'phone' => '09111222333']);
        $cart = $customer->cart()->create();

        // ---------------------------------------------------------- animals (cats & dogs only)
        $dog = AnimalCategory::create(['name' => 'Dog', 'description' => 'Dogs of all breeds and sizes']);
        $cat = AnimalCategory::create(['name' => 'Cat', 'description' => 'Cats of all breeds']);

        $customer->pets()->createMany([
            ['animal_category_id' => $dog->animal_category_id, 'name' => 'Max', 'breed' => 'Golden Retriever', 'date_of_birth' => '2023-03-14', 'gender' => 'male', 'size' => 'large', 'medical_notes' => 'Vaccinated. Loves chicken treats.'],
            ['animal_category_id' => $cat->animal_category_id, 'name' => 'Luna', 'breed' => 'Persian', 'date_of_birth' => '2024-05-02', 'gender' => 'female', 'size' => 'small', 'medical_notes' => 'Sensitive skin – use mild shampoo.'],
            ['animal_category_id' => $dog->animal_category_id, 'name' => 'Coco', 'breed' => 'Shih Tzu', 'date_of_birth' => '2021-08-20', 'gender' => 'female', 'size' => 'small', 'medical_notes' => 'Nervous with hair dryers.'],
        ]);
        $customer->addresses()->createMany([
            ['recipient_name' => 'Saw Demo', 'phone' => '09111222333', 'street_address' => 'No. 45, Inya Road', 'township' => 'Kamayut', 'city' => 'Yangon', 'is_default' => true],
            ['recipient_name' => 'Saw Demo (Office)', 'phone' => '09111222333', 'street_address' => 'Level 5, Junction City', 'township' => 'Pabedan', 'city' => 'Yangon', 'is_default' => false],
        ]);

        // ---------------------------------------------------------- shop
        $cats = collect(['Food & treats', 'Toys', 'Grooming supplies', 'Health care', 'Beds & accessories'])->mapWithKeys(fn ($n) => [
            $n => ProductCategory::create(['name' => $n, 'slug' => Str::slug($n), 'description' => "{$n} for cats and dogs", 'is_active' => true]),
        ]);

        $products = [
            ['Grain-free salmon dog food 6kg', 'Food & treats', $dog, 68000, 40],
            ['Indoor adult cat food 4kg', 'Food & treats', $cat, 32000, 25],
            ['Chicken jerky dog treats 300g', 'Food & treats', $dog, 12500, 35],
            ['Tuna wet food pouches (12 pack)', 'Food & treats', $cat, 21000, 3],
            ['Rope tug & fetch toy set', 'Toys', $dog, 12000, 30],
            ['Cat scratching tower 120cm', 'Toys', $cat, 45000, 4],
            ['Feather teaser wand', 'Toys', $cat, 6000, 20],
            ['Gentle oatmeal pet shampoo 500ml', 'Grooming supplies', null, 14000, 22],
            ['Soft slicker brush', 'Grooming supplies', null, 7500, 18],
            ['Flea & tick spot-on (3 doses)', 'Health care', $dog, 26000, 15],
            ['Joint care chews (60)', 'Health care', null, 29000, 2],
            ['Orthopedic memory foam bed', 'Beds & accessories', null, 55000, 8],
            ['Reflective dog leash (L)', 'Beds & accessories', $dog, 15000, 12],
        ];
        foreach ($products as $i => [$name, $category, $animal, $price, $stock]) {
            $p = Product::create([
                'product_category_id' => $cats[$category]->product_category_id,
                'animal_category_id' => $animal?->animal_category_id,
                'name' => $name,
                'sku' => 'PP-'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'description' => "{$name}. Carefully chosen by the Peko Paw team for healthy, happy pets.",
                'price' => $price,
                'is_active' => true,
            ]);
            $p->inventory()->create(['stock_quantity' => $stock, 'reorder_level' => 5]);
        }
        $first = Product::orderBy('product_id')->first();
        $cart->items()->create(['product_id' => $first->product_id, 'quantity' => 1]);

        // ---------------------------------------------------------- spa
        // Packages and add-on services are separate tables. Appointment length = package + chosen add-ons.
        // No slot rows: free times are computed from booked intervals (config/shop.php → spa).
        foreach ([
            ['Fresh & Clean', 15000, 45, "Shampoo & conditioner\nBlow-dry & brushing\nEar cleaning"],
            ['Full Grooming', 30000, 90, "Bath & blow-dry\nHaircut & styling\nNail trim & ear cleaning"],
            ['Royal Pamper', 48000, 150, "Full grooming\nRelax massage\nTeeth cleaning\nPaw balm"],
        ] as [$name, $price, $minutes, $desc]) {
            SpaPackage::create(['name' => $name, 'price' => $price, 'duration_minutes' => $minutes, 'description' => $desc, 'is_active' => true]);
        }
        foreach ([
            ['Nail & Paw Care', 8000, 20, 'Nail trim, filing and paw balm'],
            ['Teeth Cleaning', 12000, 20, 'Brushing and fresh-breath treatment'],
            ['Flea & Tick Bath', 16000, 40, 'Medicated bath with pet-safe products'],
            ['De-shedding Treatment', 18000, 40, 'Removes loose undercoat, reduces shedding'],
            ['Relax Massage', 20000, 30, 'Gentle full-body massage for anxious pets'],
        ] as [$name, $price, $minutes, $desc]) {
            Service::create(['name' => $name, 'price' => $price, 'duration_minutes' => $minutes, 'description' => $desc, 'is_active' => true]);
        }

        // ---------------------------------------------------------- hotel (availability = rooms in service − overlapping bookings)
        $types = [
            ['Cozy Room', 25000, 1, "A private room for one pet of any size.\n2 × 2 m · 2 walks a day · Daily photos · Soft bedding", ['R-101', 'R-102', 'R-103', 'R-104']],
            ['Garden Suite', 35000, 2, "A larger suite for up to two pets from the same home, with garden access.\n3 × 3 m · Garden access · Group play · Daily video call", ['R-201', 'R-202', 'R-203']],
            ['Royal Suite', 40000, 3, "Our best suite for up to three pets, with a personal caretaker.\n4 × 3 m · Window view & TV · Personal caretaker · Free spa bath", ['R-301', 'R-302']],
        ];
        foreach ($types as [$name, $price, $max, $desc, $numbers]) {
            $type = RoomType::create(['name' => $name, 'price_per_night' => $price, 'max_pets' => $max, 'description' => $desc, 'is_active' => true]);
            foreach ($numbers as $no) {
                Room::create(['room_type_id' => $type->room_type_id, 'room_number' => $no, 'status' => 'available']);
            }
        }
    }
}
