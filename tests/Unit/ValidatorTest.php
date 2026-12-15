<?php

declare(strict_types=1);

namespace Tests\Unit;

use Core\Validator;
use PHPUnit\Framework\TestCase;

final class ValidatorTest extends TestCase
{
    public function testPassesValidDataAndTrimsStrings(): void
    {
        $v = Validator::make([
            'username' => '  ahmed  ',
            'phone' => '0522000000',
            'price' => '25.50',
            'role' => 'cashier',
            'email' => 'ahmed@example.com',
        ], [
            'username' => 'required|string|min:3|max:50',
            'phone' => 'nullable|string|max:30',
            'price' => 'required|decimal:2|min:0',
            'role' => 'required|in:owner,manager,cashier',
            'email' => 'nullable|email',
        ]);

        $this->assertTrue($v->passes());
        $this->assertSame([], $v->errors());
        $this->assertSame('ahmed', $v->validated()['username']);
        $this->assertSame('0522000000', $v->validated()['phone']);
        $this->assertSame('25.50', $v->validated()['price']);
    }

    public function testFailsOnInvalidInputs(): void
    {
        $v = Validator::make([
            'username' => 'ab',
            'price' => '12.345',
            'role' => 'superuser',
            'entry' => 'abc12345',
            'entry_confirm' => 'mismatch',
        ], [
            'username' => 'required|min:3',
            'price' => 'required|decimal:2',
            'role' => 'required|in:owner,cashier',
            'entry_confirm' => 'required|same:entry',
            'branch_id' => 'required|integer',
        ]);

        $this->assertTrue($v->fails());
        $errors = $v->errors();
        $this->assertArrayHasKey('username', $errors);
        $this->assertArrayHasKey('price', $errors);
        $this->assertArrayHasKey('role', $errors);
        $this->assertArrayHasKey('entry_confirm', $errors);
        $this->assertArrayHasKey('branch_id', $errors);
    }
}
