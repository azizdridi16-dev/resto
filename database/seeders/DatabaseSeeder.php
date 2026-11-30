<?php

namespace Database\Seeders;

use App\Models\BusinessSetting;
use App\Models\Category;
use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\Product;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Settings (idempotent key/value) — marketplace currency is the
        //    Tunisian dinar (DT), so the legacy euro value is migrated too.
        foreach (BusinessSetting::defaults() as $key => $value) {
            BusinessSetting::firstOrCreate(['key' => $key], ['value' => $value]);
        }
        BusinessSetting::set('currency', 'DT');
        BusinessSetting::forgetCache();

        // 2. Partner restaurants (the marketplace itself)
        $restaurants = [
            [
                'name' => 'Délice d\'Or', 'slug' => 'delice-dor',
                'cuisine' => 'Français, Cuisine maison',
                'description' => 'Notre maison historique : entrées, plats du jour, pizzas et desserts préparés chaque matin avec des produits frais.',
                'phone' => '71 889 40 40', 'email' => 'contact@delice-dor.tn',
                'address' => '12 avenue Habib Bourguiba', 'city' => 'Tunis',
                'opening_hours' => 'Lun – Sam : 11h30 – 23h00',
                'rating' => 4.7, 'delivery_minutes' => 30,
                'delivery_fee' => 2.90, 'min_order' => 15,
                'active' => true, 'is_featured' => true,
                'logo_path' => 'images/restaurants/logo-delice-dor.svg',
                'cover_path' => 'images/restaurants/cover-delice-dor.svg',
            ],
            [
                'name' => 'Pizzeria Napoli', 'slug' => 'pizzeria-napoli',
                'cuisine' => 'Pizza, Italien',
                'description' => 'Pâte levée 48 h, four à bois et produits italiens importés. La vraie napoletaine à Tunis.',
                'phone' => '71 745 12 12', 'email' => 'contact@napoli.tn',
                'address' => 'Route de la Marsa, Lac 2', 'city' => 'Le Kram',
                'opening_hours' => 'Tous les jours : 12h00 – 00h00',
                'rating' => 4.8, 'delivery_minutes' => 25,
                'delivery_fee' => 3.50, 'min_order' => 12,
                'active' => true, 'is_featured' => true,
                'logo_path' => 'images/restaurants/logo-napoli.svg',
                'cover_path' => 'images/restaurants/cover-napoli.svg',
            ],
            [
                'name' => 'Chez Fares', 'slug' => 'chez-fares',
                'cuisine' => 'Fast-food, Tacos',
                'description' => 'Tacos, burgers et poulet croustillant préparés à la commande. Livraison rapide dans le grand Tunis.',
                'phone' => '73 220 88 88', 'email' => 'contact@chez-fares.tn',
                'address' => 'Rue du 9 Avril, Ariana', 'city' => 'Ariana',
                'opening_hours' => 'Tous les jours : 11h00 – 02h00',
                'rating' => 4.5, 'delivery_minutes' => 20,
                'delivery_fee' => 3.00, 'min_order' => 10,
                'active' => true, 'is_featured' => false,
                'logo_path' => 'images/restaurants/logo-fares.svg',
                'cover_path' => 'images/restaurants/cover-fares.svg',
            ],
            [
                'name' => 'La Calypso', 'slug' => 'la-calypso',
                'cuisine' => 'Fruits de mer, Méditerranéen',
                'description' => 'Poissons et coquillages du jour, pêchés chaque matin à La Goulette. Terrasse face à la mer.',
                'phone' => '71 368 55 55', 'email' => 'contact@la-calypso.tn',
                'address' => 'Front de mer, Sidi Bou Saïd', 'city' => 'Sidi Bou Saïd',
                'opening_hours' => 'Mar – Dim : 12h00 – 23h30',
                'rating' => 4.6, 'delivery_minutes' => 40,
                'delivery_fee' => 4.50, 'min_order' => 25,
                'active' => true, 'is_featured' => true,
                'logo_path' => 'images/restaurants/logo-calypso.svg',
                'cover_path' => 'images/restaurants/cover-calypso.svg',
            ],
        ];

        foreach ($restaurants as $data) {
            Restaurant::firstOrCreate(['slug' => $data['slug']], $data);
        }

        $restaurantId = fn (string $slug) => Restaurant::where('slug', $slug)->first()->id;

        // 3. Internal accounts — secure demo credentials (documented, change in prod)
        User::firstOrCreate(['email' => 'admin@delice-dor.fr'], [
            'name' => 'Admin Principal',
            'password' => Hash::make('Admin1234'),
            'role' => 'admin',
            'restaurant_id' => null,
            'active' => true,
        ]);

        User::firstOrCreate(['email' => 'staff@delice-dor.fr'], [
            'name' => 'Sarah Employée',
            'password' => Hash::make('Staff1234'),
            'role' => 'staff',
            'restaurant_id' => null,
            'active' => true,
        ]);

        User::firstOrCreate(['email' => 'driver@delice-dor.tn'], [
            'name' => 'Livreur Démo',
            'password' => Hash::make('Livreur1234'),
            'role' => 'driver',
            'active' => true,
            'available' => true,
        ]);

        // 3b. One manager account per partner restaurant ("Espace restaurant")
        $managers = [
            ['delice@delice-dor.tn', 'Walid Gérant', 'Admin1234', 'delice-dor'],
            ['napoli@napoli.tn', 'Marco Napoli', 'Napoli1234', 'pizzeria-napoli'],
            ['fares@chez-fares.tn', 'Fares Ben Youssef', 'Fares1234', 'chez-fares'],
            ['calypso@la-calypso.tn', 'Sonia Calypso', 'Calypso1234', 'la-calypso'],
        ];

        foreach ($managers as [$email, $name, $password, $slug]) {
            User::firstOrCreate(['email' => $email], [
                'name' => $name,
                'password' => Hash::make($password),
                'role' => 'restaurant',
                'restaurant_id' => $restaurantId($slug),
                'active' => true,
            ]);
        }

        // 4. Delivery zones
        DeliveryZone::firstOrCreate(['name' => 'Centre-ville'], [
            'description' => 'Rayon de 0 à 3 km',
            'fee' => 2.90,
            'min_order' => 15,
            'active' => true,
        ]);
        DeliveryZone::firstOrCreate(['name' => 'Banlieue proche'], [
            'description' => 'Rayon de 3 à 7 km',
            'fee' => 4.90,
            'min_order' => 25,
            'active' => true,
        ]);
        DeliveryZone::firstOrCreate(['name' => 'Périphérie'], [
            'description' => 'Rayon de 7 à 12 km',
            'fee' => 6.90,
            'min_order' => 35,
            'active' => true,
        ]);

        // 5. Categories
        $categories = [
            ['name' => 'Entrées', 'slug' => 'entrees', 'sort_order' => 1,
                'description' => 'Pour commencer en douceur', 'image_path' => 'images/cat-entrees.svg'],
            ['name' => 'Plats principaux', 'slug' => 'plats', 'sort_order' => 2,
                'description' => 'Le cœur de notre cuisine', 'image_path' => 'images/cat-plats.svg'],
            ['name' => 'Pizzas', 'slug' => 'pizzas', 'sort_order' => 3,
                'description' => 'Pâte fine, cuites à la flamme', 'image_path' => 'images/cat-pizzas.svg'],
            ['name' => 'Salades & Bowls', 'slug' => 'salades', 'sort_order' => 4,
                'description' => 'Frais, colorés et nourrissants', 'image_path' => 'images/cat-salades.svg'],
            ['name' => 'Desserts', 'slug' => 'desserts', 'sort_order' => 5,
                'description' => 'Le plaisir sucré', 'image_path' => 'images/cat-desserts.svg'],
            ['name' => 'Boissons', 'slug' => 'boissons', 'sort_order' => 6,
                'description' => 'Fraîcheur garantie', 'image_path' => 'images/cat-boissons.svg'],
            ['name' => 'Tacos & Burgers', 'slug' => 'snacks', 'sort_order' => 7,
                'description' => 'Rapide, généreux, réconfortant', 'image_path' => 'images/cat-snacks.svg'],
            ['name' => 'Fruits de mer', 'slug' => 'fruits-de-mer', 'sort_order' => 8,
                'description' => 'La mer dans l\'assiette', 'image_path' => 'images/cat-fruits-de-mer.svg'],
        ];

        foreach ($categories as $data) {
            Category::firstOrCreate(['slug' => $data['slug']], $data);
        }

        $cat = fn (string $slug) => Category::where('slug', $slug)->first()->id;

        // 6. Products — the historic catalogue belongs to Délice d'Or
        $products = [
            // Entrées
            ['entrees', 'Velouté du jour', 'Crème de légumes de saison, huile d\'olive et croûtons dorés.', 5.90, 'images/prod-soupe.svg', ['vegetarian', 'healthy', 'gluten_free'], true, 4.6, 64],
            ['entrees', 'Bruschetta Tomate', 'Pain grillé, tomates fraîches, basilic et mozzarella di bufala.', 6.50, 'images/prod-bruschetta.svg', ['vegetarian', 'fast'], true, 4.7, 82],
            ['entrees', 'Anneaux de calamar', 'Calamar tendre pané, sauce tartare maison. 8 pièces.', 8.90, 'images/prod-calamars.svg', ['seafood', 'fast'], false, 4.5, 47],
            ['entrees', 'Rouleaux de printemps', 'Légumes croquants, vermicelles et sauce cacahuète.', 6.90, 'images/prod-springrolls.svg', ['vegetarian', 'vegan', 'healthy'], false, 4.4, 38],

            // Plats principaux
            ['plats', 'Entrecôte grillée', 'Pièce de bœuf maturée, frites maison et sauce au poivre.', 21.90, 'images/prod-entrecote.svg', ['meat', 'signature'], true, 4.8, 126],
            ['plats', 'Poulet rôti aux herbes', 'Poulet fermier, jus réduit, légumes rôtis et riz parfumé.', 16.50, 'images/prod-poulet.svg', ['meat', 'kids'], true, 4.7, 154],
            ['plats', 'Filet de saumon', 'Saumon rôti, beurre citronné, légumes verts et quinoa.', 19.90, 'images/prod-saumon.svg', ['fish', 'healthy', 'gluten_free'], false, 4.7, 91],
            ['plats', 'Burger maison', 'Bœuf frais, cheddar affiné, oignons confits, frites.', 14.90, 'images/prod-burger.svg', ['meat', 'kids', 'fast'], true, 4.8, 203],
            ['plats', 'Pâtes Carbonara', 'Guanciale, pecorino, œufs frais — la recette romaine.', 13.90, 'images/prod-pasta.svg', ['fast'], false, 4.6, 88],
            ['plats', 'Tajine de poulet', 'Poulet, citron confit, olives et épices douces. Servi avec semoule.', 17.50, 'images/prod-tajine.svg', ['meat', 'signature', 'gluten_free'], false, 4.9, 76],

            // Pizzas (photos réelles intégrées — voir plus bas)
            ['pizzas', 'Pizza Margherita', 'Sauce tomate San Marzano, mozzarella fior di latte, basilic frais.', 11.50, 'images/products/pizza-margherita.jpg', ['vegetarian', 'kids'], true, 4.7, 178],
            ['pizzas', 'Pizza Pepperoni', 'Généreuse couche de pepperoni croquant et mozzarella.', 13.90, 'images/products/pizza-pepperoni.jpg', ['meat', 'spicy', 'fast'], true, 4.8, 165],
            ['pizzas', 'Quattro Formaggi', 'Mozzarella, gorgonzola, chèvre et parmesan — pour les amateurs.', 14.50, 'images/products/pizza-quattro.jpg', ['vegetarian'], false, 4.6, 72],
            ['pizzas', 'Pizza Végétarienne', 'Légumes grillés de saison, tomates cerises et roquette.', 12.90, 'images/prod-veggie.svg', ['vegetarian', 'vegan', 'healthy'], false, 4.5, 94],

            // Salades & bowls
            ['salades', 'Salade César', 'Poulet grillé, parmesan, croûtons et sauce César maison.', 12.90, 'images/prod-cesar.svg', ['meat', 'fast'], true, 4.6, 112],
            ['salades', 'Bowl Avocado', 'Avocado, quinoa, edamame, tomates et vinaigrette sésame.', 13.50, 'images/prod-bowl.svg', ['vegetarian', 'vegan', 'healthy', 'gluten_free'], false, 4.7, 86],
            ['salades', 'Salade Grecque', 'Tomates, concombre, feta AOP, olives Kalamata et origan.', 11.50, 'images/prod-grecque.svg', ['vegetarian', 'healthy', 'gluten_free'], false, 4.5, 97],

            // Desserts
            ['desserts', 'Tiramisu', 'Mascarpone onctueux, café expresso et cacao amer.', 6.90, 'images/prod-tiramisu.svg', ['vegetarian', 'sweet', 'signature'], true, 4.9, 189],
            ['desserts', 'Brownie glacé', 'Brownie tiède, glace vanille et sauce chocolat.', 7.50, 'images/prod-brownie.svg', ['vegetarian', 'sweet', 'kids'], false, 4.8, 143],
            ['desserts', 'Cheesecake', 'Gâteau crémeux, coulée de fruits rouges.', 7.20, 'images/prod-cheesecake.svg', ['vegetarian', 'sweet'], false, 4.7, 121],
            ['desserts', 'Glace artisanale', 'Trois parfums au choix : vanille, chocolat, pistache.', 5.50, 'images/prod-glace.svg', ['vegetarian', 'sweet', 'kids', 'gluten_free'], false, 4.6, 108],

            // Boissons
            ['boissons', 'Jus d\'orange frais', 'Oranges pressées à la commande, sans sucre ajouté.', 4.50, 'images/prod-jus.svg', ['vegetarian', 'vegan', 'healthy', 'gluten_free'], true, 4.8, 167],
            ['boissons', 'Limonade maison', 'Citrons frais, eau pétillante et menthe.', 4.20, 'images/prod-limonade.svg', ['vegetarian', 'vegan', 'healthy', 'gluten_free'], false, 4.6, 92],
            ['boissons', 'Café gourmet', 'Arabica de spécialité, torréfaction artisanale.', 2.90, 'images/prod-cafe.svg', ['vegetarian', 'vegan', 'fast', 'gluten_free'], false, 4.7, 214],
            ['boissons', 'Milkshake vanille', 'Glace artisanale et vanille de Madagascar.', 5.90, 'images/prod-milkshake.svg', ['vegetarian', 'sweet', 'kids'], false, 4.7, 131],
        ];

        $mainId = $restaurantId('delice-dor');

        foreach ($products as [$catSlug, $name, $desc, $price, $image, $tags, $featured, $rating, $orders]) {
            Product::firstOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'category_id' => $cat($catSlug),
                    'restaurant_id' => $mainId,
                    'name' => $name,
                    'description' => $desc,
                    'price' => $price,
                    'image_path' => $image,
                    'available' => true,
                    'is_featured' => $featured,
                    'tags' => $tags,
                    'rating' => $rating,
                    'orders_count' => $orders,
                ]
            );
        }

        // 6b. Every product created before the marketplace existed stays with
        //     the historic restaurant (keeps old rows consistent after migrate).
        Product::whereNull('restaurant_id')->update(['restaurant_id' => $mainId]);

        // 6c. Real pizza photos (dropped in public/images/products/ by the client)
        $pizzaPhotos = [
            'pizza-margherita' => 'images/products/pizza-margherita.jpg',
            'pizza-pepperoni' => 'images/products/pizza-pepperoni.jpg',
            'quattro-formaggi' => 'images/products/pizza-quattro.jpg',
        ];
        foreach ($pizzaPhotos as $slug => $path) {
            Product::where('slug', $slug)->update(['image_path' => $path]);
        }

        // 6d. Partner restaurant offers — each one uploads its own menu
        $partners = [
            'pizzeria-napoli' => [
                ['pizzas', 'Pizza Reine', 'Sauce tomate, mozzarella fior di latte, jambon et champignons frais.', 12.50, ['fast'], true, 4.7, 214],
                ['pizzas', 'Pizza Kefta', 'Viande hachée épicée, tomates, oignons rouges et cumin.', 14.00, ['meat', 'spicy'], true, 4.8, 186],
                ['pizzas', 'Pizza Thon & Olives', 'Thon albacore, olives noires, oignons et mozzarella.', 13.00, ['seafood'], false, 4.5, 97],
                ['pizzas', 'Pizza 4 Fromages', 'Mozzarella, gorgonzola, chèvre et parmesan DOP.', 14.50, ['vegetarian'], false, 4.6, 132],
                ['pizzas', 'Calzone Farcie', 'Chausson italien : jambon, mozzarella, champignons et œuf.', 13.50, ['fast', 'meat'], false, 4.5, 74],
                ['salades', 'Salade Italienne', 'Roquette, tomates séchées, parmesan et huile d\'olive.', 9.50, ['vegetarian', 'healthy'], false, 4.6, 61],
            ],
            'chez-fares' => [
                ['snacks', 'Tacos 3 viandes', 'Poulet, bœuf et frites enveloppés dans une sauce fromage fondante.', 13.00, ['fast', 'meat'], true, 4.7, 342],
                ['snacks', 'Burger Fares', 'Double steak grillé, cheddar affiné, bacon et oignons frits.', 14.50, ['meat', 'kids'], true, 4.8, 276],
                ['snacks', 'Poulet pané & frites', 'Aiguillettes de poulet croustillantes et frites maison.', 11.00, ['fast', 'kids'], true, 4.6, 198],
                ['snacks', 'Panini poulet-cheddar', 'Pain grillé au four, poulet, cheddar et tomates fraîches.', 9.00, ['fast'], false, 4.5, 88],
                ['boissons', 'Assiette de frites', 'Frites fraîches dorées, sauce au choix (fromage ou ketchup).', 5.00, ['vegetarian', 'kids'], false, 4.4, 156],
                ['desserts', 'Milkshake Oreo', 'Glace vanille, lait et éclats de biscuits au chocolat.', 6.50, ['sweet', 'kids'], false, 4.7, 121],
            ],
            'la-calypso' => [
                ['fruits-de-mer', 'Plateau de fruits de mer', 'Crevettes, moules, bulots et langoustines — pour 2 personnes.', 32.00, ['seafood', 'signature'], true, 4.9, 87],
                ['fruits-de-mer', 'Filet de dorade grillé', 'Dorade rôtis au citron, légumes de saison et riz parfumé.', 24.00, ['fish', 'healthy'], true, 4.7, 64],
                ['fruits-de-mer', 'Calamars de la Calypso', 'Anneaux de calamar panés à la semoule, sauce tartare.', 12.50, ['seafood', 'fast'], false, 4.6, 112],
                ['fruits-de-mer', 'Salade de poulpe', 'Poulpe mariné, tomates, olives, cumin et citron.', 13.50, ['seafood', 'healthy', 'gluten_free'], false, 4.7, 58],
                ['plats', 'Couscous au poisson', 'Bouillon épicé, poissons frais du jour et semoule roulée.', 22.00, ['fish', 'signature'], false, 4.8, 76],
                ['boissons', 'Jus de grenade pressé', 'Grenades fraîches pressées à la commande, sans sucre.', 5.50, ['vegan', 'healthy'], false, 4.6, 143],
            ],
        ];

        foreach ($partners as $slug => $dishes) {
            $rId = $restaurantId($slug);

            foreach ($dishes as [$catSlug, $name, $desc, $price, $tags, $featured, $rating, $orders]) {
                Product::firstOrCreate(
                    ['slug' => Str::slug($name)],
                    [
                        'category_id' => $cat($catSlug),
                        'restaurant_id' => $rId,
                        'name' => $name,
                        'description' => $desc,
                        'price' => $price,
                        'image_path' => 'images/products/' . Str::slug($name) . '.svg',
                        'available' => true,
                        'is_featured' => $featured,
                        'tags' => $tags,
                        'rating' => $rating,
                        'orders_count' => $orders,
                    ]
                );
            }
        }

        // 7. Sample orders (for a lively dashboard) — one batch per restaurant,
        //    created only when that particular demo order does not exist yet.
        $sampleOrders = [
            'delice-dor' => [
                ['Jean Dupont', '06 12 34 56 89', 'pickup', null, null, ['Pizza Margherita' => 2, 'Jus d\'orange frais' => 1], 'preparing', '12:15'],
                ['Marie Leroy', '06 98 76 54 32', 'delivery', '8 rue des Fleurs, 3e étage', 'Centre-ville', ['Burger maison' => 1, 'Salade César' => 1, 'Tiramisu' => 1], 'ready', '12:45'],
                ['Ahmed Benali', '07 11 22 33 44', 'pickup', null, null, ['Tajine de poulet' => 2], 'done', '13:00'],
                ['Sophie Martin', '06 55 44 33 22', 'delivery', '24 avenue du Parc', 'Banlieue proche', ['Entrecôte grillée' => 1, 'Pizza Pepperoni' => 1, 'Brownie glacé' => 2], 'confirmed', '19:30'],
                ['Lucas Petit', '06 77 88 99 00', 'pickup', null, null, ['Poulet rôti aux herbes' => 1, 'Limonade maison' => 2], 'received', '12:30'],
                ['Emma Roux', '06 44 55 66 77', 'delivery', '15 rue de la Gare', 'Centre-ville', ['Bowl Avocado' => 2, 'Jus d\'orange frais' => 2], 'received', '13:15'],
            ],
            'pizzeria-napoli' => [
                ['Yassine Trabelsi', '55 321 987 6', 'pickup', null, null, ['Pizza Reine' => 2, 'Salade Italienne' => 1], 'preparing', '12:45'],
                ['Rania Bouzid', '21 778 665 5', 'delivery', '9 rue de l\'Indépendance, Lac 1', 'Centre-ville', ['Pizza Kefta' => 1, 'Pizza 4 Fromages' => 1], 'confirmed', '19:15'],
            ],
            'chez-fares' => [
                ['Nadia Gharbi', '22 456 789 0', 'delivery', '5 rue de la Corniche', 'Centre-ville', ['Tacos 3 viandes' => 2, 'Milkshake Oreo' => 1], 'confirmed', '19:00'],
                ['Aziz Hamdi', '50 667 889 9', 'pickup', null, null, ['Burger Fares' => 1, 'Assiette de frites' => 2], 'received', '20:15'],
            ],
            'la-calypso' => [
                ['Mehdi Sahli', '98 112 233 4', 'delivery', '12 lotissement El Manar', 'Banlieue proche', ['Plateau de fruits de mer' => 1], 'received', '20:30'],
                ['Sirine Khelifi', '24 114 477 8', 'delivery', '3 front de mer, Sidi Bou Saïd', 'Banlieue proche', ['Filet de dorade grillé' => 2, 'Jus de grenade pressé' => 2], 'confirmed', '13:00'],
            ],
        ];

        foreach ($sampleOrders as $slug => $samples) {
            $rId = $restaurantId($slug);

            foreach ($samples as [$name, $phone, $mode, $address, $zoneName, $items, $status, $slot]) {
                // Idempotent: one demo order per customer name.
                if (Order::where('customer_name', $name)->exists()) {
                    continue;
                }

                $subtotal = 0.0;
                $itemRows = [];

                foreach ($items as $productName => $qty) {
                    $product = Product::where('name', $productName)->first();
                    if (!$product) continue;
                    $line = round($product->price * $qty, 2);
                    $subtotal += $line;
                    $itemRows[] = [
                        'product_id' => $product->id,
                        'product_name' => $product->name,
                        'unit_price' => $product->price,
                        'quantity' => $qty,
                        'line_total' => $line,
                    ];
                }

                if (empty($itemRows)) continue;

                $zone = $zoneName ? DeliveryZone::where('name', $zoneName)->first() : null;
                $fee = $zone ? (float) $zone->fee : 0.0;

                $order = Order::create([
                    'reference' => Order::generateReference(),
                    'restaurant_id' => $rId,
                    'customer_name' => $name,
                    'phone' => $phone,
                    'email' => Str::slug($name) . '@exemple.tn',
                    'fulfillment_type' => $mode,
                    'address' => $address,
                    'delivery_zone_id' => $zone?->id,
                    'slot' => $slot,
                    'subtotal' => $subtotal,
                    'delivery_fee' => $fee,
                    'total' => round($subtotal + $fee, 2),
                    'status' => $status,
                ]);

                foreach ($itemRows as $row) {
                    $order->items()->create($row);
                }

                $order->statusLogs()->create([
                    'status' => 'received',
                    'user_id' => null,
                    'note' => 'Commande enregistrée en ligne',
                ]);

                if ($status !== 'received') {
                    $order->statusLogs()->create([
                        'status' => $status,
                        'user_id' => null,
                        'note' => 'Mise à jour de démonstration',
                    ]);
                }
            }
        }

        // Backfill historic orders to the restaurant owning their products.
        Order::whereNull('restaurant_id')
            ->with('items.product')
            ->chunkById(100, function ($orders): void {
                foreach ($orders as $order) {
                    $restaurantId = $order->items
                        ->pluck('product.restaurant_id')
                        ->filter()
                        ->first();

                    if ($restaurantId) {
                        $order->update(['restaurant_id' => $restaurantId]);
                    }
                }
            });
    }
}
