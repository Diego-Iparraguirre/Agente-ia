<?php

namespace Tests\Unit\Support;

use App\Support\Telefono;
use PHPUnit\Framework\TestCase;

class TelefonoTest extends TestCase
{
    public function test_numbers_with_country_code_are_normalized_to_nine_digits(): void
    {
        $this->assertSame('987654321', Telefono::normalizar('+51987654321'));
        $this->assertSame('987654321', Telefono::normalizar('+51 987 654 321'));
        $this->assertSame('987654321', Telefono::normalizar('0051-987-654-321'));
        $this->assertSame('987654321', Telefono::normalizar('51987654321'));
        $this->assertSame('987654321', Telefono::normalizar('987 654 321'));
    }

    public function test_numbers_that_cannot_be_normalized_keep_their_digits(): void
    {
        $this->assertSame('5198765432', Telefono::normalizar('+51 987 654 32'));
        $this->assertSame('12345', Telefono::normalizar('12-345'));
        $this->assertNull(Telefono::normalizar('  '));
        $this->assertNull(Telefono::normalizar(null));
        $this->assertFalse(Telefono::esValido('12345'));
        $this->assertTrue(Telefono::esValido('+51 987 654 321'));
    }
}
