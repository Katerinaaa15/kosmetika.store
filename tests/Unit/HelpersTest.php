<?php
namespace Tests\Unit;
use Tests\TestCase;
/**
 * Palīgfunkcijas localized_price() testi: cenas formatējums atkarībā no lietotnes valodas.
 */
class HelpersTest extends TestCase
{
    // Latviešu valoda: komats kā decimālzīme, atstarpe kā tūkstošu atdalītājs
    public function test_localized_price_formats_price_in_latvian_locale(): void
    {
        app()->setLocale('lv');
        $result = localized_price(1234.5);
        $this->assertSame('1 234,50', $result);
    }
    // Angļu valoda: punkts kā decimālzīme, komats kā tūkstošu atdalītājs
    public function test_localized_price_formats_price_in_english_locale(): void
    {
        app()->setLocale('en');
        $result = localized_price(1234.5);
        $this->assertSame('1,234.50', $result);
    }
    // Veselam skaitlim vienmēr tiek pievienotas divas decimāldaļas
    public function test_localized_price_adds_two_decimal_places(): void
    {
        app()->setLocale('lv');
        $result = localized_price(5);
        $this->assertSame('5,00', $result);
    }

    // Robežvērtība: nulle
    public function test_localized_price_formats_zero_correctly(): void
    {
        app()->setLocale('lv');
        $result = localized_price(0);
        $this->assertSame('0,00', $result);
    }

    // Decimālskaitlis tiek formatēts ar komatu (lv)
    public function test_localized_price_formats_decimal_price_correctly(): void
    {
        app()->setLocale('lv');
        $result = localized_price(9.89);
        $this->assertSame('9,89', $result);
    }
}