<?php

namespace Tests\Unit;

use App\Enums\UserStatus;
use PHPUnit\Framework\TestCase;

class UserStatusTest extends TestCase
{
    public function test_only_active_users_can_login(): void
    {
        $this->assertTrue(UserStatus::Active->canLogin());
        $this->assertFalse(UserStatus::Suspended->canLogin());
        $this->assertSame('Suspendu', UserStatus::Suspended->label());
    }
}
