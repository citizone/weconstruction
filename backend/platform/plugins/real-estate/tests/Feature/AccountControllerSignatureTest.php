<?php

namespace Botble\RealEstate\Tests\Feature;

use Botble\RealEstate\Http\Controllers\AccountController;
use Botble\RealEstate\Http\Controllers\UnverifiedAccountController;
use Botble\RealEstate\Models\Account;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionMethod;
use Tests\TestCase;

class AccountControllerSignatureTest extends TestCase
{
    use RefreshDatabase;

    public function testAccountControllerShowSignatureIsContravariant(): void
    {
        $reflection = new ReflectionMethod(AccountController::class, 'show');
        $params = $reflection->getParameters();

        $this->assertNotEmpty($params);
        $firstParam = $params[0];

        // Type should accept int|string|Account
        $type = (string) $firstParam->getType();
        $this->assertTrue(
            str_contains($type, 'Account') || str_contains($type, 'int') || str_contains($type, 'string'),
            "AccountController::show parameter type ({$type}) is incompatible with BaseController"
        );
    }

    public function testUnverifiedAccountControllerShowSignatureIsContravariant(): void
    {
        $reflection = new ReflectionMethod(UnverifiedAccountController::class, 'show');
        $params = $reflection->getParameters();

        $this->assertNotEmpty($params);
        $firstParam = $params[0];

        $type = (string) $firstParam->getType();
        $this->assertTrue(
            str_contains($type, 'int') || str_contains($type, 'string'),
            "UnverifiedAccountController::show parameter type ({$type}) is incompatible with BaseController"
        );
    }
}

