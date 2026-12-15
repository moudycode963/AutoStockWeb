<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FahrzeugRegelnTest extends TestCase
{
    private static function gueltigeDaten(array $abweichung = []): array
    {
        return $abweichung + [
            'marke'          => 'VW',
            'modell'         => 'Golf',
            'erstzulassung'  => '2021-05-12',
            'kilometerstand' => '45000',
            'kraftstoff'     => 'Benzin',
            'ankaufspreis'   => '14500.00',
            'verkaufspreis'  => '',
        ];
    }

    public function testGueltigeStammdatenWerdenAkzeptiert(): void
    {
        $this->assertNull(FahrzeugRegeln::pruefeStammdaten(self::gueltigeDaten()));
        $this->assertNull(FahrzeugRegeln::pruefeStammdaten(self::gueltigeDaten(['verkaufspreis' => '16999.99'])));
    }

    #[DataProvider('ungueltigeStammdaten')]
    public function testUngueltigeStammdatenWerdenAbgelehnt(array $abweichung, string $erwarteterText): void
    {
        $fehler = FahrzeugRegeln::pruefeStammdaten(self::gueltigeDaten($abweichung));

        $this->assertNotNull($fehler);
        $this->assertStringContainsString($erwarteterText, $fehler);
    }

    public static function ungueltigeStammdaten(): array
    {
        return [
            'Marke fehlt'              => [['marke' => ''], 'Marke'],
            'Modell zu lang'           => [['modell' => str_repeat('x', 51)], 'Modell'],
            'Datum ist kein Datum'     => [['erstzulassung' => 'quatsch'], 'Erstzulassung'],
            'Datum existiert nicht'    => [['erstzulassung' => '2021-02-30'], 'Erstzulassung'],
            'Datum in der Zukunft'     => [['erstzulassung' => '2999-01-01'], 'Erstzulassung'],
            'Kraftstoff unbekannt'     => [['kraftstoff' => 'Holz'], 'Kraftstoff'],
            'Kilometer negativ'        => [['kilometerstand' => '-5'], 'Kilometerstand'],
            'Ankaufspreis negativ'     => [['ankaufspreis' => '-100'], 'Ankaufspreis'],
            'Ankaufspreis zu groß'     => [['ankaufspreis' => '100000000'], 'Ankaufspreis'],
            'Verkaufspreis kein Preis' => [['verkaufspreis' => 'abc'], 'Verkaufspreis'],
        ];
    }

    public function testFinPruefung(): void
    {
        $this->assertNull(FahrzeugRegeln::pruefeFin('WVWZZZ1JZ12345678'));
        $this->assertNotNull(FahrzeugRegeln::pruefeFin('ZUKURZ'));
        $this->assertNotNull(FahrzeugRegeln::pruefeFin('WVWZZZ1JZ1234567O'), 'O ist nicht erlaubt');
        $this->assertNotNull(FahrzeugRegeln::pruefeFin("WVWZZZ1JZ12345678\n"));
    }

    public function testAufbereitungDarfNichtUebersprungenWerden(): void
    {
        $this->assertNotContains('Verfügbar', FahrzeugRegeln::erlaubteStatusUebergaenge('Angekauft', true));
        $this->assertNotContains('Verkauft', FahrzeugRegeln::erlaubteStatusUebergaenge('Angekauft', true));
    }

    public function testNurGeschaeftsfuehrungDarfVerkaufZuruecknehmen(): void
    {
        $this->assertSame(['Verkauft'], FahrzeugRegeln::erlaubteStatusUebergaenge('Verkauft', false));
        $this->assertContains('Verfügbar', FahrzeugRegeln::erlaubteStatusUebergaenge('Verkauft', true));
    }
}
