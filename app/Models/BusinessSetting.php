<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Key/value store for restaurant settings (hours, modes, contact info...).
 * Values are cached to keep public pages fast.
 */
class BusinessSetting extends Model
{
    protected $fillable = ['key', 'value'];

    public static function defaults(): array
    {
        return [
            'restaurant_name' => 'Le Délice d\'Or',
            'tagline' => 'Cuisine du monde, faite maison',
            'address' => '12 Avenue des Gourmets, 75011 Paris',
            'phone' => '+33 1 23 45 67 89',
            'email' => 'contact@delice-dor.fr',
            'opening_hours' => "Lun – Ven : 12h00 – 14h30 · 19h00 – 23h00\nSam – Dim : 12h00 – 15h00 · 19h00 – 23h30",
            'opening_json' => json_encode([
                'mon' => ['12:00-14:30', '19:00-23:00'],
                'tue' => ['12:00-14:30', '19:00-23:00'],
                'wed' => ['12:00-14:30', '19:00-23:00'],
                'thu' => ['12:00-14:30', '19:00-23:00'],
                'fri' => ['12:00-14:30', '19:00-23:30'],
                'sat' => ['12:00-15:00', '19:00-23:30'],
                'sun' => ['12:00-15:00', '19:00-22:30'],
            ]),
            'pickup_enabled' => '1',
            'delivery_enabled' => '1',
            'delivery_radius' => '10',
            'currency' => 'DT',
            'currency_code' => 'EUR',
            'social_instagram' => 'https://instagram.com/',
            'social_facebook' => 'https://facebook.com/',
            'chatbot_enabled' => '1',
            'chatbot_welcome' => 'Bonjour 👋 Je suis l\'assistant du Délice d\'Or ! Dites-moi ce que vous avez envie de manger (ex : « un plat végétarien moins de 15 DT », « quelque chose de piquant », « une pizza ») et je vous trouve la meilleure offre.',
            'footer_note' => 'Le Délice d\'Or — Votre restaurant de quartier depuis 1998.',
        ];
    }

    /**
     * Get a setting value (with fallback to defaults, then null).
     */
    public static function get(string $key, ?string $default = null): ?string
    {
        $settings = Cache::remember('business_settings', now()->addMinutes(30), function () {
            return static::pluck('value', 'key')->all();
        });

        if (array_key_exists($key, $settings) && $settings[$key] !== null) {
            return $settings[$key];
        }

        if (array_key_exists($key, self::defaults())) {
            return self::defaults()[$key];
        }

        return $default;
    }

    /**
     * Get a boolean setting.
     */
    public static function bool(string $key): bool
    {
        return in_array(static::get($key), ['1', 'true', 'yes', true], true);
    }

    public static function set(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget('business_settings');
    }

    public static function forgetCache(): void
    {
        Cache::forget('business_settings');
    }

    /**
     * Opening hours as a structured array: [day => [['12:00','14:30'], ...]]
     */
    public static function openingHours(): array
    {
        $json = static::get('opening_json', self::defaults()['opening_json']);
        $decoded = json_decode($json ?: '[]', true);

        if (!is_array($decoded)) {
            $decoded = json_decode(self::defaults()['opening_json'], true);
        }

        // Normalise to [day => [['start','end'], ...]]
        $normalised = [];
        foreach ($decoded as $day => $ranges) {
            $normalised[$day] = [];
            foreach ((array) $ranges as $range) {
                if (is_string($range) && str_contains($range, '-')) {
                    [$start, $end] = explode('-', $range, 2);
                    $normalised[$day][] = [trim($start), trim($end)];
                } elseif (is_array($range)) {
                    $normalised[$day][] = $range;
                }
            }
        }

        return $normalised;
    }

    /**
     * Time slots offered to the customer (derived from opening hours).
     *
     * @return array<int, string>
     */
    public static function availableSlots(): array
    {
        $hours = static::openingHours();
        // Locale-independent day key: date('w') → 0 = Sunday … 6 = Saturday.
        $days = ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'];
        $dayKey = $days[(int) date('w')] ?? 'mon';

        $ranges = $hours[$dayKey] ?? $hours['mon'] ?? [];
        $slots = [];

        foreach ($ranges as [$start, $end]) {
            [$sh, $sm] = array_map('intval', explode(':', $start));
            [$eh, $em] = array_map('intval', explode(':', $end));

            for ($h = $sh; $h <= $eh; $h++) {
                foreach ([0, 30] as $m) {
                    $minutes = $h * 60 + $m;

                    if ($minutes < $sh * 60 + $sm) {
                        continue; // before the opening of the range
                    }
                    if ($minutes >= $eh * 60 + $em) {
                        break; // the closing time is not orderable
                    }

                    $slots[] = sprintf('%02d:%02d', $h, $m);
                }
            }
        }

        return array_values(array_unique($slots));
    }
}
