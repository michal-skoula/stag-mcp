<?php

namespace App\Mcp\Concerns;

use App\Models\User;

/**
 * The caller's language for text STAG can translate.
 *
 * STAG answers in Czech unless asked otherwise, so only English is ever sent.
 * Only pass it to endpoints whose translated output no code matches against:
 * `terminy` and `programy` send labels the tools map from their Czech form.
 */
trait UsesPreferredLanguage
{
    /**
     * "en", or null to leave STAG's Czech default.
     *
     * @param  string|null  $requested  A tool argument, which beats the preference.
     */
    protected function preferredLanguage(?string $requested = null): ?string
    {
        if ($requested !== null) {
            return $requested;
        }

        $user = auth()->user();

        return $user instanceof User && $user->preferences?->language === 'en' ? 'en' : null;
    }
}
