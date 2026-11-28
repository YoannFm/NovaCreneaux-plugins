<?php

namespace NovaPlugin\Affichage;

use App\Services\ActivityLogger;
use App\Services\SettingService;
use Illuminate\Support\Str;

/**
 * Jeton secret de l'adresse de l'ecran : sans lui, la page publique repond 404. Le renouveler coupe l'ancienne
 * adresse (ecran perdu, adresse diffusee par erreur).
 */
class ScreenToken
{
    private const KEY = 'plugin.affichage.token';

    public function __construct(private SettingService $settings) {}

    public function current(): string
    {
        $token = (string) $this->settings->get(self::KEY, '');
        if ($token === '') {
            $token = $this->store();
        }

        return $token;
    }

    public function renew(): string
    {
        $token = $this->store();
        ActivityLogger::log("Adresse de l'écran d'affichage renouvelée");

        return $token;
    }

    public function matches(string $token): bool
    {
        return hash_equals($this->current(), $token);
    }

    private function store(): string
    {
        $token = Str::random(40);
        $this->settings->set(self::KEY, $token);

        return $token;
    }
}
