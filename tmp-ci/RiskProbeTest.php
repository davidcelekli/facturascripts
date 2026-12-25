<?php

namespace FacturaScripts\Test\Core\Model;

use FacturaScripts\Core\Base\MiniLog;
use FacturaScripts\Core\Lib\Calculator;
use FacturaScripts\Core\Lib\CustomerRiskTools;
use FacturaScripts\Core\Model\Cliente;
use FacturaScripts\Core\Model\FacturaCliente;
use FacturaScripts\Core\Model\PedidoCliente;
use FacturaScripts\Core\Tools;
use FacturaScripts\Test\Traits\DefaultSettingsTrait;
use PHPUnit\Framework\TestCase;

final class RiskProbeTest extends TestCase
{
    use DefaultSettingsTrait;

    public function testProbe(): void
    {
        self::setDefaultSettings();
        self::installAccountingPlan();
        $this->scenario('Cliente de ejemplo MXN', new PedidoCliente(), 10000, 'MXN', 20);
        $this->scenario('Cliente de ejemplo GBP', new FacturaCliente(), 4500, 'GBP', 0.85);
        $this->assertTrue(true);
    }

    private function scenario(string $name, $doc, float $total, string $cur, float $rate): void
    {
        $c = new Cliente();
        $c->nombre = $c->razonsocial = $name;
        $c->cifnif = 'EJEMPLO' . mt_rand(1, 999);
        $c->riesgomax = 5000;
        $this->assertTrue($c->save());
        $doc->setSubject($c);
        $doc->coddivisa = $cur;
        $doc->tasaconv = $rate;
        $this->fill($doc, $total);
        $c->reload();
        MiniLog::clear();
        $next = new PedidoCliente();
        $next->setSubject($c);
        $ok = $this->fill($next, 100);
        $msgs = array_column(MiniLog::read('', ['warning', 'error']), 'message');
        fwrite(STDERR, sprintf(
            "PROBE code=%s %s total=%s %s rate=%s stored_risk=%s limit=%s next_order_100_EUR=%s msgs=%s\n",
            $c->codcliente, $doc->modelClassName(), $doc->total, $cur, $rate, $c->riesgoalcanzado, $c->riesgomax,
            $ok ? 'ALLOWED' : 'REFUSED', json_encode($msgs, JSON_UNESCAPED_UNICODE)
        ));
        if ($ok) {
            $next->delete();
        }
    }

    private function fill($doc, float $total): bool
    {
        if (false === $doc->save()) {
            return false;
        }
        $line = $doc->getNewLine();
        $line->cantidad = 1;
        $line->descripcion = 'Ejemplo';
        $line->pvpunitario = $total;
        $line->setTax(null);
        $line->save();
        $lines = $doc->getLines();
        return Calculator::calculate($doc, $lines, true);
    }
}
