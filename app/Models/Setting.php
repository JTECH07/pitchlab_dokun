<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;

/**
 * Paramètres plateforme modifiables depuis l'administration.
 * Les valeurs en base ont priorité sur les variables d'environnement
 * (voir config/dokun.php) pour les taux de commission.
 */
class Setting extends Model
{
    protected $guarded = [];

    /**
     * Clés pilotées par l'administration → clés de config/dokun.php.
     */
    public const CONFIG_KEYS = [
        'commission_reservation_rate' => 'dokun.commission_reservation_rate',
        'commission_marketplace_rate' => 'dokun.commission_marketplace_rate',
        'commission_partner_rate' => 'dokun.commission_partner_rate',
        'min_service_fee' => 'dokun.min_service_fee',
    ];

    public static function getValue(string $key, mixed $default = null): mixed
    {
        if (!Schema::hasTable('settings')) {
            return $default;
        }

        $value = static::where('key', $key)->value('value');

        return $value ?? $default;
    }

    public static function setValue(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value === null ? null : (string) $value]);
    }

    /**
     * Projette les valeurs en base dans la config applicative.
     * Appelé au boot (AppServiceProvider) et après chaque sauvegarde admin,
     * pour que tous les services de paiement utilisent les taux à jour.
     */
    public static function applyCommissionConfig(): void
    {
        try {
            if (!Schema::hasTable('settings')) {
                return;
            }

            $values = static::whereIn('key', array_keys(self::CONFIG_KEYS))
                ->pluck('value', 'key');

            foreach (self::CONFIG_KEYS as $settingKey => $configKey) {
                if (!$values->has($settingKey) || $values->get($settingKey) === null) {
                    continue;
                }
                Config::set($configKey, $settingKey === 'min_service_fee'
                    ? (int) $values->get($settingKey)
                    : (float) $values->get($settingKey));
            }
        } catch (\Throwable $e) {
            // Base pas encore migrée (premier déploiement) : les valeurs
            // d'environnement restent applicables.
        }
    }
}
