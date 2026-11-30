<?php

namespace App\Services\Chatbot;

use App\Models\BusinessSetting;
use App\Models\Category;
use App\Models\Product;
use App\Services\CartService;

/**
 * Customer-facing chatbot: understands natural-language requests in French,
 * then recommends the best products from the live menu.
 *
 * Pipeline: normalise → extract entities → detect intent → score products →
 * compose a reply with product cards and quick replies.
 *
 * No external API: everything runs from the database, so it works offline,
 * costs nothing and always reflects current availability and prices.
 */
class ChatbotService
{
    /** Conversation context stored in session for follow-up questions. */
    public const CONTEXT_KEY = 'chatbot_context';
    public const HISTORY_KEY = 'chatbot_history';

    /** @var array<string, string> normalised word => canonical token */
    protected const SYNONYMS = [
        // dietary / style
        'vegetarien' => 'vegetarian', 'vegetarienne' => 'vegetarian', 'veggie' => 'vegetarian',
        'vegan' => 'vegan', 'vegetalien' => 'vegan',
        'piquant' => 'spicy', 'epice' => 'spicy', 'epicee' => 'spicy', 'piment' => 'spicy',
        'pimente' => 'spicy', 'pimentee' => 'spicy', 'fort' => 'spicy', 'hot' => 'spicy',
        'sansgluten' => 'gluten_free', 'gluten' => 'gluten_free', 'celiaque' => 'gluten_free',
        'healthy' => 'healthy', 'sain' => 'healthy', 'saine' => 'healthy', 'leger' => 'healthy',
        'legere' => 'healthy', 'dietetique' => 'healthy', 'bienfait' => 'healthy',
        'mer' => 'seafood', 'fruitsdemer' => 'seafood', 'poisson' => 'fish', 'saumon' => 'fish',
        'crevette' => 'seafood', 'crevettes' => 'seafood', 'calamar' => 'seafood',
        'viande' => 'meat', 'boeuf' => 'meat', 'bouef' => 'meat', 'steak' => 'meat',
        'poulet' => 'meat', 'volaille' => 'meat', 'agneau' => 'meat', 'porc' => 'meat',
        'dolce' => 'sweet', 'sucre' => 'sweet', 'chocolat' => 'sweet',
        'gateau' => 'sweet', 'enfant' => 'kids', 'enfants' => 'kids',
        'rapide' => 'fast', 'vite' => 'fast', 'express' => 'fast', 'press' => 'fast',
        'signature' => 'signature', 'meilleur' => 'signature', 'meilleure' => 'signature',
        'specialite' => 'signature', 'maison' => 'signature',

        // categories
        'entree' => 'cat:entrees', 'entrees' => 'cat:entrees', 'pourcommencer' => 'cat:entrees',
        'plat' => 'cat:plats', 'plats' => 'cat:plats', 'principal' => 'cat:plats',
        'principaux' => 'cat:plats', 'viandes' => 'cat:plats',
        'pizza' => 'cat:pizzas', 'pizzas' => 'cat:pizzas',
        'salade' => 'cat:salades', 'salades' => 'cat:salades', 'bowl' => 'cat:salades',
        'bowls' => 'cat:salades', 'healthyfood' => 'cat:salades',
        'boisson' => 'cat:boissons', 'boissons' => 'cat:boissons', 'boire' => 'cat:boissons',
        'jus' => 'cat:boissons', 'limonade' => 'cat:boissons', 'cafe' => 'cat:boissons',
        'boissonfraiche' => 'cat:boissons', 'dessert' => 'cat:desserts', 'desserts' => 'cat:desserts',
        'gourmand' => 'cat:desserts', 'gourmandise' => 'cat:desserts',
    ];

    /** @var array<int, string> intent keywords (normalised) */
    protected const INTENT_KEYWORDS = [
        'recommend' => ['recommande', 'recommande', 'conseil', 'conseillez', 'suggere', 'suggerez',
            'quel', 'quelle', 'quels', 'quelles', 'quoi', 'que', 'choisir', 'choix', 'idee', 'idees',
            'meilleur', 'meilleure', 'meilleurs', 'meilleures', 'top', 'conseillez', 'proposer',
            'proposez', 'affame', 'faim', 'envie', 'manger', 'repas', 'offre', 'offres', 'promotion',
            'promo', 'bonplan', 'bon plan', 'reduction', 'reduit', 'pascher', 'rapidepousse'],
        'search' => ['cherche', 'chercher', 'trouve', 'trouver', 'voir', 'affiche', 'afficher',
            'menu', 'carte', 'list', 'catalogue', 'dispo', 'disponible', 'disponibles'],
        'hours' => ['horaire', 'horaires', 'ouvert', 'ferme', 'fermeture', 'ouverture',
            'heure', 'heures', 'quand', 'clos', 'open'],
        'address' => ['adresse', 'ou', 'ou se trouve', 'ou etes', 'ou sont', 'localisation', 'situe', 'situé',
            'trouverle', 'comment y aller', 'comment venir', 'itineraire', 'map', 'geoloc'],
        'delivery' => ['livraison', 'livrer', 'livre', 'livrez', 'livrechez', 'livrera', 'zone', 'zones', 'domicile',
            'délai', 'delai', 'combien', 'frais'],
        'pickup' => ['retrait', 'emporter', 'click', 'collect', 'àemporter', 'aemporter'],
        'payment' => ['payer', 'paiement', 'payez', 'regler', 'cb', 'especes', 'espèces', 'liquide',
            'ticket', 'visa', 'mastercard', 'howtopay', 'carte bancaire'],
        'reservation' => ['reserve', 'reserver', 'réservation', 'reservation', 'table',
            'place', 'places', 'couvert', 'couverts', 'booking'],
        'order_status' => ['commande', 'commander', 'commandez', 'suivi', 'statut', 'etat',
            'avance', 'avancement', 'reference', 'numero'],
        'greeting' => ['bonjour', 'bonsoir', 'salut', 'coucou', 'hello', 'bonnejournee',
            'bonnesoiree', 'coucou', 'yo', 'cc'],
        'thanks' => ['merci', 'parfait', 'super', 'genial', 'excellent', 'top', 'nickel', 'bien'],
        'bye' => ['auvoir', 'aurevoir', 'bonnejournee', 'bonnesoiree', 'ciao', 'adieu', 'bye'],
    ];

    /** Common dish keywords → product matching hints. */
    protected const DISH_HINTS = [
        'burger' => ['burger'], 'pizza' => ['pizza'], 'pates' => ['pâtes', 'pasta', 'spaghetti'],
        'tiramisu' => ['tiramisu'], 'salade' => ['salade'], 'soupe' => ['soupe', 'velouté'],
        'brownie' => ['brownie'], 'cheesecake' => ['cheesecake'], 'glace' => ['glace'],
        'jus' => ['jus'], 'limonade' => ['limonade'], 'cafe' => ['café', 'cafe'],
        'milkshake' => ['milkshake'], 'saumon' => ['saumon'], 'entrecote' => ['entrecôte', 'entrecote', 'steak'],
        'poulet' => ['poulet'], 'tajine' => ['tajine'], 'kebab' => ['kebab'],
        'sandwich' => ['sandwich'], 'frites' => ['frites'], 'riz' => ['riz'],
        'gateau' => ['gâteau', 'gateau'], 'creme' => ['crème', 'creme'],
    ];

    protected CartService $cart;
    protected GeminiChatService $gemini;

    public function __construct(CartService $cart, GeminiChatService $gemini)
    {
        $this->cart = $cart;
        $this->gemini = $gemini;
    }

    /**
     * Main entry point.
     *
     * @param  string  $message  raw user message
     * @param  array  $context  previous conversation context (from session)
     * @return array{reply: string, products: array, quick_replies: array, context: array, action: ?array}
     */
    public function handle(string $message, array $context = [], array $history = []): array
    {
        if (!BusinessSetting::bool('chatbot_enabled')) {
            return [
                'reply' => 'Le chatbot est momentanément désactivé. Vous pouvez consulter notre carte ou nous appeler.',
                'products' => [],
                'quick_replies' => ['Voir la carte 📖'],
                'context' => [],
                'action' => null,
            ];
        }

        $normalised = $this->normalise($message);
        $entities = $this->extractEntities($normalised, $message);
        $intent = $this->detectIntent($normalised, $entities, $context);

        // Merge entities with previous context only for genuine follow-ups
        // ("et moins cher ?", "et sans gluten ?").
        $entities = $this->mergeContext($entities, $context, $normalised);

        $handler = 'handle' . str_replace(' ', '', ucwords(str_replace('_', ' ', $intent)));

        if (method_exists($this, $handler)) {
            $response = $this->{$handler}($entities, $normalised, $context);
        } else {
            $response = $this->handleRecommend($entities, $normalised, $context);
        }

        if (in_array($intent, ['greeting', 'thanks', 'bye', 'recommend'], true)
            && $this->gemini->isConfigured()) {
            $generatedReply = $this->gemini->reply(
                $message,
                $response['products'] ?? [],
                $response['reply'] ?? '',
                $history
            );

            if ($generatedReply !== null) {
                $response['reply'] = $generatedReply;
                if ($intent === 'recommend' && $this->hasNoRecommendationCriteria($entities)) {
                    $response['products'] = [];
                    $response['quick_replies'] = ['🌟 Mes coups de cœur', '📖 Voir la carte'];
                    $response['action'] = null;
                }
            } else {
                $response['reply'] = "Mon assistant IA est temporairement indisponible. Je continue avec mes réponses habituelles :\n\n"
                    . $response['reply'];
            }
        }

        $response['context'] = [
            'intent' => $intent,
            'entities' => $entities,
            'last_product_ids' => array_column($response['products'] ?? [], 'id'),
            'turn' => ($context['turn'] ?? 0) + 1,
        ];

        return $response;
    }

    protected function hasNoRecommendationCriteria(array $entities): bool
    {
        return empty($entities['tags'])
            && empty($entities['category'])
            && !isset($entities['budget_max'])
            && !isset($entities['budget_min'])
            && empty($entities['keywords'])
            && empty($entities['meal_moment']);
    }

    /* ------------------------------------------------------------------ */
    /* Intent handlers                                                     */
    /* ------------------------------------------------------------------ */

    protected function handleGreeting(array $entities, string $normalised, array $context): array
    {
        $welcome = BusinessSetting::get('chatbot_welcome', 'Bonjour !');

        return [
            'reply' => $welcome,
            'products' => [],
            'quick_replies' => [
                '🌟 Mes coups de cœur',
                '🥗 Un plat végétarien',
                '🍕 Une pizza',
                '💰 Moins de 10 DT',
                '🕐 Vos horaires',
            ],
            'action' => null,
        ];
    }

    protected function handleThanks(array $entities, string $normalised, array $context): array
    {
        return [
            'reply' => 'Avec plaisir 😊 N\'hésitez pas si vous avez d\'autres questions, ou passez commande quand vous voulez !',
            'products' => [],
            'quick_replies' => ['🛒 Voir mon panier', '📖 Voir la carte', '✉️ Nous contacter'],
            'action' => null,
        ];
    }

    protected function handleBye(array $entities, string $normalised, array $context): array
    {
        return [
            'reply' => 'Au revoir et à bientôt chez Le Délice d\'Or 👋',
            'products' => [],
            'quick_replies' => ['✉️ Nous contacter'],
            'action' => null,
        ];
    }

    protected function handleHours(array $entities, string $normalised, array $context): array
    {
        $hours = BusinessSetting::get('opening_hours');
        $today = strtolower(now()->locale('fr')->isoFormat('ddd'));
        $dayKey = ['mon' => 'lun', 'tue' => 'mar', 'wed' => 'mer', 'thu' => 'jeu',
            'fri' => 'ven', 'sat' => 'sam', 'sun' => 'dim'][$today] ?? null;

        $reply = "🕐 **Nos horaires :**\n" . $hours;

        if ($dayKey && str_contains(strtolower($hours), $dayKey)) {
            $reply .= "\n\nNous sommes actuellement ouverts selon ces horaires.";
        }

        return [
            'reply' => $reply,
            'products' => [],
            'quick_replies' => ['✉️ Nous contacter', '📍 Votre adresse', '📖 Voir la carte'],
            'action' => null,
        ];
    }

    protected function handleAddress(array $entities, string $normalised, array $context): array
    {
        $address = BusinessSetting::get('address');
        $phone = BusinessSetting::get('phone');

        return [
            'reply' => "📍 **Nous trouver :**\n{$address}\n\n📞 Téléphone : {$phone}\n\nVous pouvez venir sur place ou commander en livraison selon votre zone.",
            'products' => [],
            'quick_replies' => ['🚚 Livraison & zones', '✉️ Nous contacter'],
            'action' => null,
        ];
    }

    protected function handleDelivery(array $entities, string $normalised, array $context): array
    {
        $zones = \App\Models\DeliveryZone::where('active', true)->get();

        if ($zones->isEmpty()) {
            $reply = 'Nous assurons actuellement le retrait sur place. La livraison sera bientôt disponible !';
        } else {
            $reply = "🚚 **Livraison et frais :**\n";
            foreach ($zones as $zone) {
                $fee = $zone->fee > 0 ? money($zone->fee) : 'Gratuit';
                $min = $zone->min_order > 0
                    ? ' (minimum ' . money($zone->min_order) . ')'
                    : '';
                $reply .= "• **{$zone->name}** — {$fee}{$min}\n";
            }
            $reply .= "\n💡 Les frais s'affichent toujours dans le récapitulatif avant la validation.";
        }

        return [
            'reply' => $reply,
            'products' => [],
            'quick_replies' => ['🛒 Commander', '🕐 Horaires'],
            'action' => null,
        ];
    }

    protected function handlePickup(array $entities, string $normalised, array $context): array
    {
        return [
            'reply' => "🥡 **Retrait sur place :** vous commandez en ligne, vous choisissez un créneau, puis vous passez récupérer votre commande au comptoir — zéro attente !\n\nFrais de retrait : **0,000 DT**.",
            'products' => [],
            'quick_replies' => ['🛒 Commander maintenant', '📖 Voir la carte'],
            'action' => null,
        ];
    }

    protected function handlePayment(array $entities, string $normalised, array $context): array
    {
        return [
            'reply' => "💳 **Paiement :** pour cette version, le paiement s'effectue **au retrait ou à la livraison** (espèces, carte bancaire, tickets restaurant acceptés sur place).\n\nLe paiement en ligne arrivera dans une prochaine version.",
            'products' => [],
            'quick_replies' => ['🛒 Commander', '🚚 Livraison & zones'],
            'action' => null,
        ];
    }

    protected function handleReservation(array $entities, string $normalised, array $context): array
    {
        return [
            'reply' => 'Cette plateforme est dédiée aux commandes à emporter et à la livraison. Dites-moi ce que vous souhaitez manger et je vous aiderai à commander.',
            'products' => [],
            'quick_replies' => ['📖 Voir la carte', '🚚 Livraison & zones', '🥡 Retrait sur place'],
            'action' => null,
        ];
    }

    protected function handleOrderStatus(array $entities, string $normalised, array $context): array
    {
        return [
            'reply' => "📦 **Suivi de commande :** après validation, votre page de confirmation affiche le statut en temps réel : reçue → confirmée → en préparation → prête → en livraison → terminée.\n\nGardez votre référence (format **CMD-XXXXXX**) : elle est votre preuve de commande, et le livreur vous contacte aussi par **WhatsApp**.",
            'products' => [],
            'quick_replies' => ['🛒 Commander', '📖 Voir la carte'],
            'action' => null,
        ];
    }

    protected function handleSearch(array $entities, string $normalised, array $context): array
    {
        // "je cherche une pizza" → recommendation filtered by that query
        if (!empty($entities['query']) || !empty($entities['category']) || !empty($entities['tags'])) {
            return $this->handleRecommend($entities, $normalised, $context);
        }

        // Otherwise show the menu categories
        $categories = Category::where('active', true)->withCount(['products' => function ($q) {
            $q->where('available', true);
        }])->orderBy('sort_order')->get();

        $reply = "📖 **Notre carte :**\n";
        $quick = [];
        foreach ($categories as $cat) {
            $reply .= "• **{$cat->name}** — {$cat->products_count} plats\n";
            $quick[] = $cat->name;
        }
        $quick[] = '🌟 Mes coups de cœur';

        return [
            'reply' => $reply,
            'products' => $this->recommendProducts(['featured' => true], 3),
            'quick_replies' => array_slice($quick, 0, 5),
            'action' => null,
        ];
    }

    /**
     * The core: recommend the best products for the extracted needs.
     */
    protected function handleRecommend(array $entities, string $normalised, array $context): array
    {
        $products = $this->recommendProducts($entities, 3);
        $reason = $this->explainNeed($entities);

        if (empty($products)) {
            // Fall back progressively: relax constraints instead of failing.
            $relaxed = $entities;
            unset($relaxed['budget_max'], $relaxed['tags']);
            $products = $this->recommendProducts($relaxed, 3);

            if (empty($products)) {
                return [
                    'reply' => "Je n'ai rien trouvé qui corresponde exactement à « {$reason} » 😅\n\nEssayez avec un autre critère, ou jetez un œil à nos coups de cœur :",
                    'products' => $this->recommendProducts(['featured' => true], 3),
                    'quick_replies' => ['🌟 Coups de cœur', '📖 Toute la carte', '🥗 Végétarien'],
                    'action' => null,
                ];
            }

            $reply = "Voilà ce qui se rapproche le plus de votre demande ({$reason}) :\n\nBon appétit ! 🍽️";
        } else {
            $count = count($products);
            $reply = $this->composeRecommendationReply($entities, $products, $reason, $count);
            $reply = $this->addHonestyNote($entities, $products, $reply);
        }

        return [
            'reply' => $reply,
            'products' => $products,
            'quick_replies' => $this->followUpReplies($entities),
            'action' => ['type' => 'cart_hint'],
        ];
    }

    /* ------------------------------------------------------------------ */
    /* Recommender engine                                                  */
    /* ------------------------------------------------------------------ */

    /**
     * Score every available product against the requested needs.
     *
     * Score = dietary/category fit + budget fit + popularity + rating + featured.
     *
     * @return array<int, array>
     */
    protected function recommendProducts(array $entities, int $limit = 3): array
    {
        $query = Product::with('category')->where('available', true);

        // Hard filters that never hurt recall: none — we score instead of
        // filtering, so a slightly-over-budget dish can still be suggested
        // when nothing else matches.

        $products = $query->get();
        $budgetMax = $entities['budget_max'] ?? null;
        $budgetMin = $entities['budget_min'] ?? null;
        $tags = $entities['tags'] ?? [];
        $category = $entities['category'] ?? null;
        $keywords = $entities['keywords'] ?? [];
        $featuredOnly = $entities['featured'] ?? false;
        $mealMoment = $entities['meal_moment'] ?? null;

        $scored = [];

        foreach ($products as $product) {
            $score = 0.0;
            $reasons = [];

            // --- tag fit (strongest signal) ---
            foreach ($tags as $tag) {
                if ($product->hasTag($tag)) {
                    $score += 55;
                    $reasons[] = $product->attributeLabels()[array_search($tag, $product->tags)] ?? $tag;
                } elseif (in_array($tag, ['vegetarian', 'vegan', 'gluten_free', 'healthy'], true)) {
                    // dietary request not matched → strong penalty (safety first)
                    $score -= 60;
                } else {
                    // preference not matched → soft penalty so real matches rank first
                    $score -= 30;
                }
            }

            // --- category fit ---
            if ($category) {
                if ($product->category && $this->normalise($product->category->name) === $this->normalise($category)) {
                    $score += 35;
                } elseif ($product->category && str_contains($this->normalise($product->category->name), $this->normalise($category))) {
                    $score += 30;
                } else {
                    $score -= 15;
                }
            }

            // --- free-text dish keywords ---
            foreach ($keywords as $keyword) {
                $haystack = $this->normalise($product->name . ' ' . ($product->description ?? '') . ' ' . ($product->category?->name ?? ''));
                if (str_contains($haystack, $this->normalise($keyword))) {
                    $score += 45;
                    $reasons[] = 'correspond à « ' . $keyword . ' »';
                }
            }

            // --- budget fit ---
            if ($budgetMax !== null) {
                if ($product->price <= $budgetMax) {
                    $score += 25;
                    // Closer to budget without exceeding is slightly better value
                    $score += 10 * ($product->price / max(1, $budgetMax));
                    $reasons[] = 'dans votre budget';
                } else {
                    $over = ($product->price - $budgetMax) / max(1, $budgetMax);
                    $score -= 45 + (60 * min(1, $over));
                }
            }

            if ($budgetMin !== null && $product->price < $budgetMin) {
                $score -= 10; // too cheap for what they asked
            }

            // --- meal moment (lunch = fast/light, dinner = hearty/signature) ---
            if ($mealMoment === 'lunch') {
                $score += $product->hasTag('fast') ? 12 : 0;
                $score += $product->hasTag('healthy') ? 8 : 0;
            } elseif ($mealMoment === 'dinner') {
                $score += $product->hasTag('signature') ? 12 : 0;
                $score += $product->hasTag('meat') ? 6 : 0;
            }

            // --- popularity & quality ---
            $score += min(20, log10(1 + $product->orders_count) * 10);
            $score += ($product->rating - 4.0) * 12;
            if ($product->is_featured) {
                $score += 15;
                $reasons[] = 'coup de cœur du chef';
            }
            if ($featuredOnly && $product->is_featured) {
                $score += 30;
            }

            // --- popularity tiebreak ---
            $score += mt_rand(0, 5) / 10;

            if ($score > 0) {
                $scored[] = ['product' => $product, 'score' => $score, 'reasons' => $reasons];
            }
        }

        usort($scored, fn ($a, $b) => $b['score'] <=> $a['score']);

        $top = array_slice($scored, 0, $limit);

        return array_map(function ($entry) {
            $product = $entry['product'];

            return [
                'id' => $product->id,
                'name' => $product->name,
                'price' => $product->price,
                'price_formatted' => money($product->price),
                'category' => $product->category?->name,
                'description' => mb_substr($product->description ?? '', 0, 110),
                'image' => $product->image_path ? asset($product->image_path) : asset('images/prod-margherita.svg'),
                'restaurant' => $product->restaurant?->name,
                'restaurant_slug' => $product->restaurant?->slug,
                'available' => (bool) $product->available,
                'tags' => $product->attributeLabels(),
                'tag_keys' => $product->tags ?? [],
                'reasons' => array_values(array_unique(array_slice($entry['reasons'], 0, 3))),
                'score' => round($entry['score'], 1),
            ];
        }, $top);
    }

    /* ------------------------------------------------------------------ */
    /* Natural language understanding                                      */
    /* ------------------------------------------------------------------ */

    /**
     * Lowercase, strip accents, collapse whitespace, extract emoji-safe tokens.
     */
    public function normalise(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');
        $text = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text) ?: $text;
        $text = str_replace(['œ', 'æ', '’', "'", '€'], ['oe', 'oe', ' ', ' ', ' euros'], $text);
        $text = preg_replace('/[^\pL\pN]+/u', ' ', $text);
        $text = trim(preg_replace('/\s+/', ' ', $text));

        return $text ?? '';
    }

    protected function extractEntities(string $normalised, string $raw): array
    {
        $entities = [
            'tags' => [],
            'category' => null,
            'budget_max' => null,
            'budget_min' => null,
            'keywords' => [],
            'query' => trim($normalised),
            'meal_moment' => null,
        ];

        // --- budget: "moins de 10€", "max 15", "entre 10 et 20", "moins de 10 euros" ---
        if (preg_match('/(?:moins\s+de|max(?:imum)?|budget|pas\s+plus\s+de|en\s+dessous\s+de)\s*(\d+(?:[.,]\d+)?)/', $normalised, $m)) {
            $entities['budget_max'] = (float) str_replace(',', '.', $m[1]);
        } elseif (preg_match('/(\d+(?:[.,]\d+)?)\s*(?:euros?|eur|dt|tnd|dinars?)\s*(?:max|ou\s+moins)?/', $normalised, $m)) {
            // "10 euros", "10 DT" or "10 dinars" alone = budget
            $entities['budget_max'] = (float) str_replace(',', '.', $m[1]);
        }

        if (preg_match('/(?:plus\s+de|minimum|min)\s*(\d+(?:[.,]\d+)?)/', $normalised, $m)) {
            $entities['budget_min'] = (float) str_replace(',', '.', $m[1]);
        }

        if (preg_match('/entre\s*(\d+)\s*et\s*(\d+)/', $normalised, $m)) {
            $entities['budget_min'] = (float) $m[1];
            $entities['budget_max'] = (float) $m[2];
        }

        // --- meal moment ---
        if (preg_match('/midi|dejeuner|petit.?dejeuner|lunch/', $normalised)) {
            $entities['meal_moment'] = 'lunch';
        } elseif (preg_match('/soir|diner|nuit|ce.?soir/', $normalised)) {
            $entities['meal_moment'] = 'dinner';
        }

        // --- party size: "pour 4", "à 4 personnes", "famille" ---
        if (preg_match('/(?:pour|a|avec|nombreux)\s*(\d{1,2})\s*(?:personnes?|pers|p\b|couverts?|amis?|gens)?/', $normalised, $m)) {
            $entities['party_size'] = (int) $m[1];
        }
        if (preg_match('/famille|en\s*famille|plusieurs|groupe|amis|team|equipe/', $normalised)) {
            $entities['party_size'] = $entities['party_size'] ?? 4;
        }

        // --- synonyms: tags & categories ---
        $compact = str_replace(' ', '', $normalised);
        foreach (self::SYNONYMS as $word => $canonical) {
            // Whole-word match first; long compounds ("sansgluten",
            // "fruitsdemer") may also appear fused inside the compact text.
            $match = (bool) preg_match('/\b' . preg_quote($word, '/') . '\b/u', $normalised)
                || (strlen($word) >= 6 && str_contains($compact, $word));

            if ($match) {
                if (str_starts_with($canonical, 'cat:')) {
                    $entities['category'] = substr($canonical, 4);
                } elseif (!in_array($canonical, $entities['tags'], true)) {
                    $entities['tags'][] = $canonical;
                }
            }
        }

        // "un dessert" → dessert category (kept separate from the sweet tag)
        if (preg_match('/\bdessert\b/u', $normalised) && !$entities['category']) {
            $entities['category'] = 'desserts';
        }

        // "sans X" constructions: sans gluten / sans viande
        if (preg_match('/sans\s+(gluten|lactose|viande)/', $normalised, $m)) {
            $map = ['gluten' => 'gluten_free', 'lactose' => 'vegetarian', 'viande' => 'vegetarian'];
            $entities['tags'][] = $map[$m[1]];
        }

        // --- dish hints → keywords ---
        foreach (self::DISH_HINTS as $hint => $keywords) {
            if (str_contains($compact, $hint) || preg_match('/\b' . preg_quote($hint, '/') . '\b/', $normalised)) {
                foreach ($keywords as $kw) {
                    if (!in_array($kw, $entities['keywords'], true)) {
                        $entities['keywords'][] = $kw;
                    }
                }
                // infer category when obvious
                if ($hint === 'pizza' && !$entities['category']) {
                    $entities['category'] = 'pizzas';
                }
                if (in_array($hint, ['salade', 'burger'] , true) && !$entities['category'] && $hint === 'salade') {
                    $entities['category'] = 'salades';
                }
            }
        }

        // Direct product-name matches from the live menu
        foreach (Product::where('available', true)->pluck('name') as $name) {
            $n = $this->normalise($name);
            if ($n && str_contains($normalised, $n)) {
                $entities['keywords'][] = $name;
            }
        }

        $entities['keywords'] = array_values(array_unique($entities['keywords']));
        $entities['tags'] = array_values(array_unique($entities['tags']));

        return $entities;
    }

    /**
     * Relative weight per intent. Info intents (hours, delivery, address…)
     * must win over the generic "recommend" fallback when both match,
     * e.g. "vous êtes ouverts à quelle heure" → hours, not recommend.
     *
     * @var array<string, int>
     */
    protected const INTENT_WEIGHTS = [
        'recommend' => 1,
        'search' => 3,
        'hours' => 3,
        'address' => 3,
        'delivery' => 3,
        'pickup' => 3,
        'payment' => 3,
        'reservation' => 3,
        'order_status' => 3,
        'greeting' => 1,
        'thanks' => 1,
        'bye' => 1,
    ];

    protected function detectIntent(string $normalised, array $entities, array $context): string
    {
        $compact = str_replace(' ', '', $normalised);

        // Very short messages ("oui", "non", "celui-là") are follow-ups
        $followUps = ['oui', 'non', 'celui', 'celle', 'cela', 'autre', 'encore', 'puis', 'aussi',
            'moinscher', 'moinsexpensif', 'lequel', 'laquelle', 'premier', 'deuxieme', 'suivant'];

        if (in_array($compact, $followUps, true) && !empty($context['intent'])) {
            if (in_array($compact, ['moinscher', 'moinsexpensif', 'autre', 'encore', 'suivant'], true)) {
                return 'recommend';
            }
            return $context['intent'];
        }

        // Score each intent by keyword hits. Keywords are matched on WORD
        // BOUNDARIES (with an optional plural suffix) so short keywords such as
        // "ou" or "que" never match inside "pour", "quelle", "quelque"…
        $scores = [];
        foreach (self::INTENT_KEYWORDS as $intent => $keywords) {
            $best = 0;
            foreach ($keywords as $keyword) {
                $k = $this->normalise($keyword);
                if ($k === '') {
                    continue;
                }

                $hit = false;

                if (str_contains($k, ' ')) {
                    // Multi-word keyword: flexible spacing, whole phrase.
                    $quoted = implode('\s+', array_map(
                        static fn (string $p) => preg_quote($p, '/'),
                        explode(' ', $k)
                    ));
                    $hit = (bool) preg_match('/\b' . $quoted . '(?:s|x|es)?\b/u', $normalised);
                } else {
                    // Single word: must start on a word boundary. A simple
                    // plural suffix is allowed ("ouvert" → "ouverts"), and
                    // keywords of 5+ chars may be a prefix of the word so
                    // conjugations/typos still match ("livre" → "livrechez").
                    $quoted = preg_quote($k, '/');
                    $hit = (bool) preg_match('/\b' . $quoted . '(?:s|x|es)?\b/u', $normalised);

                    if (!$hit && strlen($k) >= 5) {
                        $hit = (bool) preg_match('/\b' . $quoted . '\w{0,4}/u', $normalised);
                    }

                    // Long fused keywords ("aurevoir", "trouverle", "pascher")
                    // also match the compacted string.
                    if (!$hit && strlen($k) >= 6 && str_contains($compact, $k)) {
                        $hit = true;
                    }
                }

                if ($hit) {
                    $best = max($best, mb_strlen($k));
                }
            }
            if ($best > 0) {
                $scores[$intent] = $best * (self::INTENT_WEIGHTS[$intent] ?? 1);
            }
        }

        if (!empty($scores)) {
            // Highest weighted score wins; ties keep declaration order
            // (recommend is declared first but has weight 1).
            arsort($scores);
            $top = array_key_first($scores);

            // Payment keyword "carte" must not steal "voir la carte" from search:
            // a menu verb means the user wants the menu, not the payment methods.
            if ($top === 'payment' && $this->hasMenuIntent($normalised)) {
                return 'search';
            }

            // ...and the reverse: an explicit payment verb beats the menu word.
            if ($top === 'search' && $this->hasPaymentIntent($normalised)) {
                return 'payment';
            }

            return $top;
        }

        // "réservation pour 4 personnes" style: party size without keyword
        if (preg_match('/\b(?:pour|de|a)\s+\d{1,2}\s+(?:personnes?|pers|adultes?|convives)\b/u', $normalised)) {
            return 'reservation';
        }

        return 'recommend';
    }

    /**
     * True when the message explicitly asks to see the menu/card.
     */
    protected function hasMenuIntent(string $normalised): bool
    {
        return (bool) preg_match(
            '/\b(?:voir|affiche|montre|montrer|consulter|c est quoi|qu est ce que vous avez de)\s+(?:la\s+)?(?:carte|menu|catalogue)\b|\b(?:carte|menu)\s+(?:du|des|du restaurant)\b/u',
            $normalised
        );
    }

    /**
     * True when the message explicitly asks about payment methods.
     */
    protected function hasPaymentIntent(string $normalised): bool
    {
        return (bool) preg_match(
            '/\b(?:payer|payez|paiement|regler|reglez|reglement|comment\s+on\s+paie)\b/u',
            $normalised
        );
    }

    /**
     * A message is a refinement when it adds no criteria of its own and is
     * either very short or explicitly connected to the previous turn
     * ("et moins cher ?", "sans gluten ensuite ?").
     *
     * Any other message starts a fresh request, so constraints never leak
     * from one topic to the next ("une pizza" must not stick to "un dessert").
     */
    protected function isRefinement(string $normalised, array $entities): bool
    {
        $hasOwnCriteria = !empty($entities['tags'])
            || !empty($entities['category'])
            || !empty($entities['keywords'])
            || isset($entities['budget_max'])
            || isset($entities['budget_min']);

        if ($hasOwnCriteria
            && !preg_match('/^(?:et|ensuite|puis|aussi|sinon|par contre|mais|moins)\b/u', $normalised)) {
            return false;
        }

        $words = preg_split('/\s+/u', $normalised, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return count($words) <= 4
            || (bool) preg_match('/^(?:et|ensuite|puis|aussi|sinon|par contre|mais|moins)\b/u', $normalised);
    }

    protected function mergeContext(array $entities, array $context, string $normalised): array
    {
        $previous = $context['entities'] ?? [];

        if (empty($previous) || !$this->isRefinement($normalised, $entities)) {
            return $entities;
        }

        // Refinement: keep the constraints the user didn't restate.
        foreach (['budget_max', 'budget_min', 'category', 'meal_moment', 'party_size'] as $key) {
            if (!isset($entities[$key]) && isset($previous[$key])) {
                $entities[$key] = $previous[$key];
            }
        }

        if (empty($entities['tags']) && !empty($previous['tags'])) {
            $entities['tags'] = $previous['tags'];
        }

        if (empty($entities['keywords']) && !empty($previous['keywords'])) {
            $entities['keywords'] = $previous['keywords'];
        }

        // "moins cher" → tighten the previous budget by 20%
        if (preg_match('/\b(?:moins\s+cher|moins\s+couteux|pas\s+cher|all(?:é|e)ger|dans\s+le\s+moins\s+cher)\b|moinscher/u', $normalised)
            && !empty($entities['budget_max'])) {
            $entities['budget_max'] = round($entities['budget_max'] * 0.8, 2);
        }

        return $entities;
    }

    /* ------------------------------------------------------------------ */
    /* Reply composition                                                   */
    /* ------------------------------------------------------------------ */

    protected function explainNeed(array $entities): string
    {
        $parts = [];

        if (!empty($entities['keywords'])) {
            $parts[] = '« ' . implode(' », « ', array_slice($entities['keywords'], 0, 2)) . ' »';
        }

        if (!empty($entities['category'])) {
            $map = ['entrees' => 'une entrée', 'plats' => 'un plat principal', 'pizzas' => 'une pizza',
                'salades' => 'une salade', 'desserts' => 'un dessert', 'boissons' => 'une boisson'];
            $parts[] = $map[$entities['category']] ?? $entities['category'];
        }

        if (!empty($entities['tags'])) {
            $tagLabels = ['vegetarian' => 'végétarien', 'vegan' => 'végétalien', 'spicy' => 'piquant',
                'gluten_free' => 'sans gluten', 'seafood' => 'aux fruits de mer', 'fish' => 'au poisson',
                'meat' => 'à la viande', 'healthy' => 'léger', 'sweet' => 'sucré', 'kids' => 'pour enfants',
                'fast' => 'rapide', 'signature' => 'signature'];
            foreach ($entities['tags'] as $tag) {
                $parts[] = $tagLabels[$tag] ?? $tag;
            }
        }

        if (isset($entities['budget_max'])) {
            $parts[] = 'moins de ' . money($entities['budget_max']);
        }

        if (isset($entities['budget_min'])) {
            $parts[] = 'plus de ' . money($entities['budget_min']);
        }

        if (empty($parts)) {
            return 'votre envie du moment';
        }

        return implode(' + ', $parts);
    }

    /**
     * When a requested criterion (tag, category…) is matched by none of the
     * returned dishes, say so instead of pretending the results fit.
     */
    protected function addHonestyNote(array $entities, array $products, string $reply): string
    {
        $tagLabels = [
            'vegetarian' => 'végétarien', 'vegan' => 'végétalien', 'spicy' => 'piquant',
            'gluten_free' => 'sans gluten', 'seafood' => 'fruits de mer', 'fish' => 'poisson',
            'meat' => 'viande', 'healthy' => 'léger', 'sweet' => 'sucré', 'kids' => 'pour enfants',
            'fast' => 'rapide', 'signature' => 'signature',
        ];

        $missed = [];
        foreach ($entities['tags'] ?? [] as $tag) {
            $found = false;
            foreach ($products as $product) {
                if (in_array($tag, $product['tag_keys'] ?? [], true)) {
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                $missed[] = $tagLabels[$tag] ?? $tag;
            }
        }

        if ($missed) {
            $reply .= "\n\nℹ️ Aucun plat de la carte n'est actuellement étiqueté « "
                . implode(' » ni « ', $missed)
                . ' ». Voici les propositions les plus proches — dites-moi un autre critère si vous préférez.';
        }

        return $reply;
    }

    protected function composeRecommendationReply(array $entities, array $products, string $reason, int $count): string
    {
        $lead = $count === 1
            ? "J'ai trouvé **une pépite** pour {$reason} :"
            : "Voici mes **{$count} meilleures suggestions** pour {$reason} :";

        $lines = [$lead, ''];

        $restaurantNames = array_values(array_unique(array_filter(array_column($products, 'restaurant'))));

        foreach ($products as $i => $product) {
            $badge = $i === 0 ? '👑 ' : ($i === 1 ? '🥈 ' : '🥉 ');
            $from = !empty($product['restaurant']) ? ' · ' . $product['restaurant'] : '';
            $lines[] = $badge . "**{$product['name']}** — {$product['price_formatted']}{$from}";

            if (!empty($product['reasons'])) {
                $lines[] = '   ↳ ' . implode(' · ', $product['reasons']);
            }
        }

        $lines[] = '';
        $lines[] = 'Touchez **« Ajouter »** sur une carte pour le mettre directement dans votre panier 🛒';

        if (count($restaurantNames) > 1) {
            $lines[] = "\n🏪 Chaque appartient à un restaurant différent : un panier ne mélange pas les restaurants.";
        } elseif (count($restaurantNames) === 1) {
            $lines[] = "\n🏪 Tout vient de **{$restaurantNames[0]}** — un panier = un restaurant.";
        }

        if (isset($entities['budget_max'])) {
            $max = max(array_column($products, 'price'));
            $lines[] = "\n💰 Budget respecté : jusqu'à " . money($entities['budget_max']) . ' (max proposé : ' . money($max) . ').';
        }

        return implode("\n", $lines);
    }

    protected function followUpReplies(array $entities): array
    {
        $replies = [];

        if (!isset($entities['budget_max'])) {
            $replies[] = '💰 Moins de 15 DT';
        }

        if (!in_array('vegetarian', $entities['tags'] ?? [], true)) {
            $replies[] = '🥗 Options végétariennes';
        }

        if (!in_array('spicy', $entities['tags'] ?? [], true)) {
            $replies[] = '🌶️ Quelque chose de piquant';
        }

        $replies[] = '📖 Voir toute la carte';
        $replies[] = '✉️ Nous contacter';

        return array_slice($replies, 0, 5);
    }
}
