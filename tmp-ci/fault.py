import sys
p='Core/Lib/CustomerRiskTools.php'; s=open(p).read(); f=sys.argv[1]
F={
 'negrate':('.tasaconv > 0"','.tasaconv <> 0"'),
 'byrate':('.coddivisa <> " . static::database()->var2str($company->coddivisa)\n','.tasaconv <> 1"\n'),
 'eurocompany':('$company->tasaconv > 0 ? (float)$company->tasaconv : 1.0','1.0'),
 'receipts':("static::companyAmountSql('recibospagoscli.importe', 'facturascli')","'recibospagoscli.importe'"),
 'multiply':('" * " . $companyRate . " / "','" * " . $companyRate . " * "'),
 'orders':("static::companyAmountSql('total', 'pedidoscli')","'total'"),
 'notes':("static::companyAmountSql('total', 'albaranescli')","'total'"),
 'invoices':("static::companyAmountSql('total', 'facturascli')","'total'"),
 'noround':('return Tools::round(\n','return (float)(\n'),
 'roundeach':(None,None),
 'totaleuros':('" THEN " . $amount . " * " . $companyRate . " / " . $table . ".tasaconv"','" THEN " . ($amount === \'total\' ? \'totaleuros\' : $amount . " / " . $table . ".tasaconv")'),
}
a,b=F[f]
if f=='roundeach':
    for m in ('getInvoicesRisk','getDeliveryNotesRisk','getOrdersRisk'):
        a='static::%s($codcliente, $idempresa)'%m; assert s.count(a)==1; s=s.replace(a,'Tools::round(%s)'%a)
else:
    assert s.count(a)==1,(f,s.count(a)); s=s.replace(a,b)
open(p,'w').write(s); print('fault applied:',f)
