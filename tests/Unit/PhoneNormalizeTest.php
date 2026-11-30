<?php

namespace Tests\Unit;

use App\Services\SmsService;
use Tests\TestCase;

/**
 * SmsService phone normalization (8801XXXXXXXXX) and SMS segment counting.
 */
class PhoneNormalizeTest extends TestCase
{
    private SmsService $sms;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sms = new SmsService;
    }

    public function test_normalizes_local_format(): void
    {
        $this->assertSame('8801712345678', $this->sms->normalizePhone('01712345678'));
    }

    public function test_accepts_already_prefixed_and_plus_formats(): void
    {
        $this->assertSame('8801712345678', $this->sms->normalizePhone('8801712345678'));
        $this->assertSame('8801712345678', $this->sms->normalizePhone('+8801712345678'));
    }

    public function test_strips_spaces_and_dashes(): void
    {
        $this->assertSame('8801712345678', $this->sms->normalizePhone('017-1234 5678'));
        $this->assertSame('8801712345678', $this->sms->normalizePhone(' 01712345678 '));
    }

    public function test_rejects_invalid_numbers(): void
    {
        $this->assertNull($this->sms->normalizePhone('017123456'));      // too short
        $this->assertNull($this->sms->normalizePhone('017123456789'));   // too long
        $this->assertNull($this->sms->normalizePhone('01212345678'));    // 012 operator invalid
        $this->assertNull($this->sms->normalizePhone('12345'));
        $this->assertNull($this->sms->normalizePhone(''));
        $this->assertNull($this->sms->normalizePhone(null));
    }

    public function test_gsm_text_segments(): void
    {
        $this->assertSame(1, $this->sms->segmentCount('Hi'));
        $this->assertSame(1, $this->sms->segmentCount(str_repeat('a', 160)));
        $this->assertSame(2, $this->sms->segmentCount(str_repeat('a', 161)));
        $this->assertSame(1, $this->sms->segmentCount(''));
    }

    public function test_unicode_text_segments(): void
    {
        $this->assertSame(1, $this->sms->segmentCount('Due ৳500 at the shop'));
        $this->assertSame(1, $this->sms->segmentCount(str_repeat('ক', 70)));
        $this->assertSame(2, $this->sms->segmentCount(str_repeat('ক', 71)));
        $this->assertSame(2, $this->sms->segmentCount(str_repeat('ক', 137)));
        $this->assertSame(3, $this->sms->segmentCount(str_repeat('ক', 204)));
    }
}
