<?php

declare(strict_types=1);

namespace Tests\Services\TradeAccounts;

use Osmium\Services\TradeAccounts\Models\TradeAuth;
use Osmium\Services\TradeAccounts\Models\TradeCustomer;
use Osmium\Services\TradeAccounts\Models\TradeLoginAttempt;
use Osmium\Services\TradeAccounts\Models\TradeLoginMailer;
use Osmium\Services\TradeAccounts\Models\TradeMagicLink;
use Osmium\Services\TradeAccounts\Models\TradeOtpCode;
use Osmium\Services\TradeAccounts\Models\TradeStatus;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../models/TradeStatus.php';
require_once __DIR__ . '/../models/TradeLoginRules.php';
require_once __DIR__ . '/../models/TradeCustomer.php';
require_once __DIR__ . '/../models/TradeMagicLink.php';
require_once __DIR__ . '/../models/TradeOtpCode.php';
require_once __DIR__ . '/../models/TradeLoginAttempt.php';
require_once __DIR__ . '/../models/TradeLoginMailer.php';
require_once __DIR__ . '/../models/TradeAuth.php';

final class TradeAuthTest extends TestCase
{
    public function test_a_known_and_an_unknown_email_both_wait_to_the_same_minimum(): void
    {
        $active = \array_values(\array_filter(['active', 'approved'], TradeStatus::canLogin(...)))[0] ?? 'active';
        $known = ['id' => 1, 'email' => 'a@b.test', 'status' => $active, 'failed_login_attempts' => 0];

        foreach ([$known, null] as $customer) {
            $customers = $this->createStub(TradeCustomer::class);
            $customers->method('getByEmail')->willReturn($customer);
            $links = $this->createStub(TradeMagicLink::class);
            $links->method('issue')->willReturn('token');

            $waited = [];
            $session = [];
            $auth = new TradeAuth(
                customers: $customers,
                links: $links,
                codes: $this->createStub(TradeOtpCode::class),
                attempts: $this->createStub(TradeLoginAttempt::class),
                mailer: $this->createStub(TradeLoginMailer::class),
                session: $session,
                ipAddress: '127.0.0.1',
                userAgent: 'test',
                pause: function (float $seconds) use (&$waited): void {
                    $waited[] = $seconds;
                },
            );

            $this->assertTrue($auth->requestLink('a@b.test')['success']);
            $this->assertCount(1, $waited);
            $this->assertEqualsWithDelta(TradeAuth::SENT_ANSWER_SECONDS, $waited[0], 0.5);
        }
    }
}
