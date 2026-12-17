<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Mcp\Server\Methods\CallTool;
use Tests\Support\SchemaCheckingCallTool;

abstract class TestCase extends BaseTestCase
{
    /** @var array{private: string, public: string}|null Shared by every test in the run. */
    private static ?array $passportKeys = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->bind(CallTool::class, SchemaCheckingCallTool::class);

        $this->usePassportKeys();
    }

    /**
     * The MCP route falls through to Passport's guard whenever Sanctum finds no
     * token, and that guard loads its keys as it is built, so every
     * unauthenticated request needs them. A throwaway pair made once per run
     * keeps a private key out of the repository. 2048 bits is plenty for a key
     * that lives as long as the test process.
     */
    private function usePassportKeys(): void
    {
        if (self::$passportKeys === null) {
            $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
            openssl_pkey_export($key, $private);

            self::$passportKeys = [
                'private' => $private,
                'public' => openssl_pkey_get_details($key)['key'],
            ];
        }

        config([
            'passport.private_key' => self::$passportKeys['private'],
            'passport.public_key' => self::$passportKeys['public'],
        ]);
    }
}
