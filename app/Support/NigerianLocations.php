<?php

namespace App\Support;

/**
 * Canonicalises Nigerian state and LGA names.
 *
 * The app's settings use the full "Federal Capital Territory (FCT)" name,
 * while third-party postal-code datasets often use "Abuja" / "FCT" and
 * "Abuja Municipality" for the FCT's municipal LGA. Normalising both the
 * imported data and the lookup query here keeps them matching.
 */
class NigerianLocations
{
    /**
     * Canonical state names, mirroring SettingController::$nig_data.
     */
    public const STATES = [
        'Abia',
        'Adamawa',
        'Akwa Ibom',
        'Anambra',
        'Bauchi',
        'Bayelsa',
        'Benue',
        'Borno',
        'Cross River',
        'Delta',
        'Ebonyi',
        'Edo',
        'Ekiti',
        'Enugu',
        'Gombe',
        'Imo',
        'Jigawa',
        'Kaduna',
        'Kano',
        'Katsina',
        'Kebbi',
        'Kogi',
        'Kwara',
        'Lagos',
        'Nasarawa',
        'Niger',
        'Ogun',
        'Ondo',
        'Osun',
        'Oyo',
        'Plateau',
        'Rivers',
        'Sokoto',
        'Taraba',
        'Yobe',
        'Zamfara',
        'Federal Capital Territory (FCT)',
    ];

    private const STATE_ALIASES = [
        'abuja' => 'Federal Capital Territory (FCT)',
        'abuja fct' => 'Federal Capital Territory (FCT)',
        'fct' => 'Federal Capital Territory (FCT)',
        'fct abuja' => 'Federal Capital Territory (FCT)',
        'f.c.t' => 'Federal Capital Territory (FCT)',
        'federal capital territory' => 'Federal Capital Territory (FCT)',
        'federal capital territory (fct)' => 'Federal Capital Territory (FCT)',
        'federal capital territory(fct)' => 'Federal Capital Territory (FCT)',
    ];

    private const FCT_LGA_ALIASES = [
        'abuja' => 'Municipal Area Council',
        'abuja municipal' => 'Municipal Area Council',
        'abuja municipality' => 'Municipal Area Council',
        'abuja municipal area council' => 'Municipal Area Council',
        'abuja municipal council' => 'Municipal Area Council',
        'amac' => 'Municipal Area Council',
        'municipal' => 'Municipal Area Council',
        'municipal area council' => 'Municipal Area Council',
    ];

    /**
     * Return the canonical display name for a state, or the trimmed input
     * when it is not a known Nigerian state.
     */
    public static function canonicalState(?string $state): ?string
    {
        $state = self::squish($state);

        if ($state === null) {
            return null;
        }

        $key = strtolower($state);

        if (isset(self::STATE_ALIASES[$key])) {
            return self::STATE_ALIASES[$key];
        }

        foreach (self::STATES as $canonical) {
            if (strtolower($canonical) === $key) {
                return $canonical;
            }
        }

        return $state;
    }

    /**
     * Return the canonical display name for an LGA within a state.
     */
    public static function canonicalLga(?string $state, ?string $lga): ?string
    {
        $lga = self::squish($lga);

        if ($lga === null) {
            return null;
        }

        if (self::canonicalState($state) === 'Federal Capital Territory (FCT)') {
            $key = strtolower($lga);

            if (isset(self::FCT_LGA_ALIASES[$key])) {
                return self::FCT_LGA_ALIASES[$key];
            }
        }

        return $lga;
    }

    /**
     * Trim and collapse internal whitespace.
     */
    public static function squish(?string $value): ?string
    {
        $value = preg_replace('/\s+/', ' ', trim((string) $value));

        return $value === '' ? null : $value;
    }
}
