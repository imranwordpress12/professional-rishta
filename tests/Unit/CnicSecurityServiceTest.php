<?php

namespace Tests\Unit;

use App\Services\CnicSecurityService;
use Tests\TestCase;

class CnicSecurityServiceTest extends TestCase
{
    public function test_it_normalizes_validates_hashes_and_encrypts_cnic(): void
    {
        $service = app(CnicSecurityService::class);

        $this->assertTrue($service->isValid('35202-1234567-1'));
        $this->assertTrue($service->isValid('3520212345671'));
        $this->assertFalse($service->isValid('12345'));

        $this->assertSame(
            $service->hash('35202-1234567-1'),
            $service->hash('3520212345671')
        );

        $encrypted = $service->encrypt('3520212345671');
        $this->assertNotSame('3520212345671', $encrypted);
        $this->assertSame('35202-1234567-1', $service->decrypt($encrypted));
        $this->assertSame('5671', $service->last4('35202-1234567-1'));
    }
}
