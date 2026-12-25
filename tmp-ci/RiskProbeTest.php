<?php

namespace FacturaScripts\Test\Core\Model;

use FacturaScripts\Core\Lib\Calculator;
use FacturaScripts\Core\Lib\CustomerRiskTools;
use FacturaScripts\Core\Lib\ReceiptGenerator;
use FacturaScripts\Core\Model\Cliente;
use FacturaScripts\Core\Model\FacturaCliente;
use FacturaScripts\Core\Model\PedidoCliente;
use FacturaScripts\Test\Traits\DefaultSettingsTrait;
use PHPUnit\Framework\TestCase;

final class RiskProbeTest extends TestCase
{
    use DefaultSettingsTrait;

    public function testProbe(): void
    {
        self::setDefaultSettings();
        self::installAccountingPlan();
        $c = new Cliente();
        $c->nombre = $c->razonsocial = 'Probe';
        $c->cifnif = 'P' . mt_rand(1, 9999);
        $this->assertTrue($c->save());
        $f = new FacturaCliente();
        $this->assertTrue($this->fill($f, $c, 10000, 'MXN', 20));
        foreach ($f->getReceipts() as $r) {
            $r->delete();
        }
        (new ReceiptGenerator())->generate($f, 2);
        $rs = $f->getReceipts();
        $rs[0]->pagado = true;
        $rs[0]->save();
        fwrite(STDERR, sprintf(
            "PROBE2 all=%s own_company=%s other_company=%s\n",
            CustomerRiskTools::getCurrent($c->codcliente),
            CustomerRiskTools::getCurrent($c->codcliente, $f->idempresa),
            CustomerRiskTools::getCurrent($c->codcliente, 9999)
        ));

        // riesgo antiguo guardado por la versión anterior
        $c->reload();
        $c->riesgomax = 5000;
        $c->riesgoalcanzado = 10000;
        $c->save();
        $ok1 = $this->fill(new PedidoCliente(), $c, 100, 'EUR', 1);
        $c->reload();
        $s1 = $c->riesgoalcanzado;
        $c->riesgomax = 20000;
        $c->save();
        $ok2 = $this->fill(new PedidoCliente(), $c, 100, 'EUR', 1);
        $c->reload();
        fwrite(STDERR, sprintf(
            "PROBE3 stale=10000 save=%s stored=%s; limit raised: save=%s stored=%s\n",
            $ok1 ? 'ALLOWED' : 'REFUSED', $s1, $ok2 ? 'ALLOWED' : 'REFUSED', $c->riesgoalcanzado
        ));
        $this->assertTrue(true);
    }

    private function fill($doc, Cliente $c, float $total, string $cur, float $rate): bool
    {
        $doc->setSubject($c);
        $doc->coddivisa = $cur;
        $doc->tasaconv = $rate;
        if (false === $doc->save()) {
            return false;
        }
        $line = $doc->getNewLine();
        $line->cantidad = 1;
        $line->pvpunitario = $total;
        $line->setTax(null);
        $line->save();
        $lines = $doc->getLines();
        return Calculator::calculate($doc, $lines, true);
    }
}
