<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Auth\Models\Address;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\MenuItem;
use App\Modules\Catalog\Models\Restaurant;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password');

        $customer = User::query()->create([
            'name' => 'Aarav Mehta',
            'email' => 'customer@food.test',
            'phone' => '9000000001',
            'role' => UserRole::Customer,
            'password' => $password,
            'is_active' => true,
        ]);

        User::query()->create([
            'name' => 'Isha Kapoor',
            'email' => 'isha@food.test',
            'phone' => '9000000011',
            'role' => UserRole::Customer,
            'password' => $password,
            'is_active' => true,
        ]);

        $ownerOne = User::query()->create([
            'name' => 'Chef Rohan Desai',
            'email' => 'owner@food.test',
            'phone' => '9000000002',
            'role' => UserRole::RestaurantOwner,
            'password' => $password,
            'is_active' => true,
        ]);

        $ownerTwo = User::query()->create([
            'name' => 'Priya Nair',
            'email' => 'priya.owner@food.test',
            'phone' => '9000000012',
            'role' => UserRole::RestaurantOwner,
            'password' => $password,
            'is_active' => true,
        ]);

        $ownerThree = User::query()->create([
            'name' => 'Marco Almeida',
            'email' => 'marco.owner@food.test',
            'phone' => '9000000013',
            'role' => UserRole::RestaurantOwner,
            'password' => $password,
            'is_active' => true,
        ]);

        User::query()->create([
            'name' => 'Vikram Singh',
            'email' => 'rider@food.test',
            'phone' => '9000000003',
            'role' => UserRole::Rider,
            'password' => $password,
            'is_active' => true,
        ]);

        User::query()->create([
            'name' => 'Neha Rider',
            'email' => 'neha.rider@food.test',
            'phone' => '9000000014',
            'role' => UserRole::Rider,
            'password' => $password,
            'is_active' => true,
        ]);

        User::query()->create([
            'name' => 'Platform Admin',
            'email' => 'admin@food.test',
            'phone' => '9000000004',
            'role' => UserRole::Admin,
            'password' => $password,
            'is_active' => true,
        ]);

        Address::query()->create([
            'user_id' => $customer->id,
            'label' => 'home',
            'line1' => '12 MG Road, Near Deccan Gymkhana',
            'city' => 'Pune',
            'state' => 'MH',
            'postal_code' => '411001',
            'latitude' => 18.5195,
            'longitude' => 73.8553,
            'is_default' => true,
        ]);

        Address::query()->create([
            'user_id' => $customer->id,
            'label' => 'office',
            'line1' => '5th Floor, Tech Park, Hinjewadi Phase 1',
            'city' => 'Pune',
            'state' => 'MH',
            'postal_code' => '411057',
            'is_default' => false,
        ]);

        $restaurants = [
            [
                'owner' => $ownerOne,
                'name' => 'Spice Route Kitchen',
                'description' => 'Slow-cooked North Indian classics with charcoal tandoor breads.',
                'cover_image' => 'https://images.unsplash.com/photo-1585937421612-70a008356fbe?auto=format&fit=crop&w=1200&q=80',
                'phone' => '02040011001',
                'email' => 'spice@food.test',
                'address_line' => 'FC Road',
                'city' => 'Pune',
                'delivery_time_minutes' => 35,
                'delivery_fee' => 30,
                'min_order_amount' => 149,
                'categories' => [
                    'Starters' => [
                        ['Paneer Tikka', 'Charred cottage cheese with mint chutney.', 199],
                        ['Chicken Seekh Kebab', 'Minced chicken smoked over open flame.', 229],
                    ],
                    'Mains' => [
                        ['Butter Chicken', 'Creamy tomato gravy with tender chicken.', 249],
                        ['Paneer Tikka Masala', 'Cottage cheese in spiced masala.', 229],
                        ['Dal Makhani', 'Black lentils simmered overnight.', 189],
                    ],
                    'Breads' => [
                        ['Butter Naan', 'Soft tandoor bread finished with butter.', 49],
                        ['Garlic Laccha Paratha', 'Flaky layers with roasted garlic.', 59],
                    ],
                ],
            ],
            [
                'owner' => $ownerTwo,
                'name' => 'Coastal Bowl Co.',
                'description' => 'Kerala-inspired seafood, coconut curries, and bright salads.',
                'cover_image' => 'https://images.unsplash.com/photo-1559847844-5315695dadae?auto=format&fit=crop&w=1200&q=80',
                'phone' => '02040011002',
                'email' => 'coastal@food.test',
                'address_line' => 'Bandra West',
                'city' => 'Mumbai',
                'delivery_time_minutes' => 40,
                'delivery_fee' => 39,
                'min_order_amount' => 199,
                'categories' => [
                    'Bowls' => [
                        ['Malabar Fish Bowl', 'Seer fish, matta rice, coconut gravy.', 299],
                        ['Prawn Moilee Bowl', 'Mild coconut stew with steamed rice.', 319],
                    ],
                    'Plates' => [
                        ['Appam & Stew', 'Lacy appams with vegetable stew.', 219],
                        ['Kerala Fried Chicken', 'Crispy spice-rubbed chicken.', 259],
                    ],
                    'Drinks' => [
                        ['Tender Coconut Cooler', 'Chilled coconut water with lime.', 89],
                    ],
                ],
            ],
            [
                'owner' => $ownerThree,
                'name' => 'Nonna Fire Pizza',
                'description' => 'Wood-fired pizzas, fresh mozzarella, and late-night comfort.',
                'cover_image' => 'https://images.unsplash.com/photo-1513104890138-7c749659a591?auto=format&fit=crop&w=1200&q=80',
                'phone' => '02040011003',
                'email' => 'nonna@food.test',
                'address_line' => 'Indiranagar',
                'city' => 'Bengaluru',
                'delivery_time_minutes' => 28,
                'delivery_fee' => 25,
                'min_order_amount' => 179,
                'categories' => [
                    'Pizzas' => [
                        ['Margherita Classica', 'San Marzano tomato, fior di latte, basil.', 279],
                        ['Spicy Diavola', 'Calabrian chili, salami, mozzarella.', 329],
                        ['Truffle Mushroom', 'Roasted mushrooms and truffle oil.', 349],
                    ],
                    'Sides' => [
                        ['Garlic Knots', 'Butter-brushed knots with parsley.', 129],
                        ['Caesar Salad', 'Crisp romaine, anchovy dressing.', 169],
                    ],
                ],
            ],
            [
                'owner' => $ownerOne,
                'name' => 'Green Fork Cafe',
                'description' => 'Wholesome bowls, smoothies, and weekday lunch favourites.',
                'cover_image' => 'https://images.unsplash.com/photo-1512621776951-a57141f2eefd?auto=format&fit=crop&w=1200&q=80',
                'phone' => '02040011004',
                'email' => 'green@food.test',
                'address_line' => 'Connaught Place',
                'city' => 'Delhi',
                'delivery_time_minutes' => 25,
                'delivery_fee' => 20,
                'min_order_amount' => 129,
                'categories' => [
                    'Bowls' => [
                        ['Quinoa Harvest Bowl', 'Roasted veggies, feta, lemon tahini.', 239],
                        ['Chickpea Power Bowl', 'Hummus, greens, pickled onions.', 219],
                    ],
                    'Smoothies' => [
                        ['Mango Turmeric Glow', 'Alphonso mango, turmeric, oat milk.', 149],
                        ['Berry Spin Lift', 'Berries, spinach, banana.', 159],
                    ],
                ],
            ],
            [
                'owner' => $ownerTwo,
                'name' => 'Bombay Burger Club',
                'description' => 'Smash burgers, loaded fries, and thick milkshakes.',
                'cover_image' => 'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?auto=format&fit=crop&w=1200&q=80',
                'phone' => '02040011005',
                'email' => 'burger@food.test',
                'address_line' => 'Andheri East',
                'city' => 'Mumbai',
                'delivery_time_minutes' => 30,
                'delivery_fee' => 29,
                'min_order_amount' => 159,
                'categories' => [
                    'Burgers' => [
                        ['Classic Smash', 'Double patty, American cheese, pickles.', 249],
                        ['Peri Peri Chicken', 'Crispy chicken, peri mayo, slaw.', 269],
                        ['Paneer Stack', 'Grilled paneer, mint mayo, onions.', 229],
                    ],
                    'Sides' => [
                        ['Loaded Fries', 'Cheese sauce, jalapeños, herbs.', 149],
                        ['Chocolate Shake', 'Hand-spun dark chocolate milkshake.', 139],
                    ],
                ],
            ],
        ];

        foreach ($restaurants as $restaurantData) {
            $categories = $restaurantData['categories'];
            unset($restaurantData['categories']);
            $owner = $restaurantData['owner'];
            unset($restaurantData['owner']);

            $restaurant = Restaurant::query()->create([
                ...$restaurantData,
                'owner_id' => $owner->id,
                'slug' => Str::slug($restaurantData['name']),
                'is_active' => true,
            ]);

            $sort = 1;
            foreach ($categories as $categoryName => $items) {
                $category = Category::query()->create([
                    'restaurant_id' => $restaurant->id,
                    'name' => $categoryName,
                    'sort_order' => $sort++,
                    'is_active' => true,
                ]);

                foreach ($items as [$name, $description, $price]) {
                    MenuItem::query()->create([
                        'restaurant_id' => $restaurant->id,
                        'category_id' => $category->id,
                        'name' => $name,
                        'slug' => Str::slug($name),
                        'description' => $description,
                        'price' => $price,
                        'is_available' => true,
                    ]);
                }
            }
        }
    }
}
