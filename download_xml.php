<?php
require_once('config.php');

#Get batch ID from URL
$batchid = $_GET['id'];

#Get SQL data for batch if it exists and is finalized
$stmt = $db -> prepare('SELECT code, creationdate, senddate FROM batches WHERE id=? AND senddate IS NOT NULL');
$stmt -> execute([$batchid]);
$batch = $stmt -> fetch();

#Redirect if batch is nonexistent or not finalized
if (!$batch) {
    header('Location: index.php');
    exit;
}

#Load and format batch data
$code = $batch['code'];
$creationdate = date('Y-m-d\TH:i:s', strtotime($batch['creationdate']));
$senddate = $batch['senddate'];

#Load data for all transactions in batch, split by transaction type and calculate sum of charges
$trxdata = [NULL,[],[],[],[]];
$trxsums = [];
$trxcount = 0;
$grandtotal = 0;
$stmt = $db -> prepare('SELECT id, description, charge, name, bic, iban, mandate, authdate, authtype FROM transactions WHERE batchid=? ORDER BY authtype, name');
$stmt -> execute([$batchid]);
while($trx = $stmt -> fetch()) {

    #Pack transaction data into array
    array_push($trxdata[$trx['authtype']], array(
        'description' => $trx['description'],
        'charge' => $trx['charge'],
        'name' => $trx['name'],
        'bic' => $trx['bic'],
        'iban' => $trx['iban'],
        'mandate' => $trx['mandate'],
        'authdate' => strtotime($trx['authdate']),
        'authtype' => $trx['authtype']
    ));

    #Update counts and sums
    $trxsums[$trx['authtype']] += $trx['charge'];
    $trxcount++;
    $grandtotal += $trx['charge'];
}

#Load bank details from user data JSON file
$detailsfile = file_get_contents('userdata.json');
$bankdetails = json_decode($detailsfile, TRUE);

#Begin building SEPA XML file
$doc = new SimpleXMLElement('<?xml version="1.0" encoding="utf-8" ?><Document xmlns="urn:iso:std:iso:20022:tech:xsd:pain.008.001.02"/>');
$root = $doc -> addChild('CstmrDrctDbtInitn');

#Generate SEPA header
$header = $root -> addChild('GrpHdr');
$header -> addChild('MsgId', $code);
$header -> addChild('CreDtTm', $creationdate);
$header -> addChild('NbOfTxs', $trxcount);
$header -> addChild('CtrlSum', number_format($grandtotal, 2, '.', ''));
$headname = $header -> addChild('InitgPty');
$headname -> addChild('Nm', $bankdetails['org_name']);

#Process transaction data in bundles divided by transaction type
$bundlenum = 1;
foreach ($trxdata as $type => $trxbundle) {

    #Skip generation of empty bundles
    if (empty($trxbundle)) continue;

    #Generate bundle information header
    $paymentbundle = $root -> addChild('PmtInf');
    $paymentbundle -> addChild('PmtInfId', $code."-PID-0000".$bundlenum++);
    $paymentbundle -> addChild('PmtMtd', "DD");
    $paymentbundle -> addChild('NbOfTxs', count($trxbundle));
    $paymentbundle -> addChild('CtrlSum', number_format($trxsums[$type], 2, '.', ''));

    #Set transaction type information
    $typeinfo = $paymentbundle -> addChild('PmtTpInf');
    $servicelvl = $typeinfo -> addChild('SvcLvl');
    $servicelvl -> addChild('Cd', "SEPA");
    $localins = $typeinfo -> addChild('LclInstrm');
    $localins -> addChild('Cd', $bankdetails['contract_type']);
    $typeinfo -> addChild('SeqTp', authtype_to_string($type));

    #Set desired collection date
    $paymentbundle -> addChild('ReqdColltnDt', $senddate);

    #Set creditor billing information
    $creditor = $paymentbundle -> addChild('Cdtr');
    $creditor -> addChild('Nm', $bankdetails['org_name']);
    $adr = $creditor -> addChild('PstlAdr');
    $adr -> addChild('Ctry', "NL");
    $adr -> addChild('AdrLine', $bankdetails['address']);
    $adr -> addChild('AdrLine', $bankdetails['postcode']." ".$bankdetails['city']);
    $orgbank = $paymentbundle -> addChild('CdtrAcct');
    $orgbankid = $orgbank -> addChild('Id');
    $orgbankid -> addChild('IBAN', $bankdetails['iban']);
    $orgagent = $paymentbundle -> addChild('CdtrAgt');
    $orgagentid = $orgagent -> addChild('FinInstnId');
    $orgagentid -> addChild('BIC', $bankdetails['bic']);

    #Generate entries for each transaction
    foreach ($trxbundle as $idx => $trx) {

        #Generate transaction information header
        $debitinfo = $paymentbundle -> addChild('DrctDbtTxInf');
        $debitid = $debitinfo -> addChild('PmtId');
        $debitid -> addChild('EndToEndId', $code.sprintf('-%04d', $idx+1));
        $debitamt = $debitinfo -> addChild('InstdAmt', sprintf('%.2f', $trx['charge']));
        $debitamt -> addAttribute('Ccy', "EUR");

        #Set mandate information
        $transaction = $debitinfo -> addChild('DrctDbtTx');
        $mandateinfo = $transaction -> addChild('MndtRltdInf');
        $mandateinfo -> addChild('MndtId', $trx['mandate']);
        $mandateinfo -> addChild('DtOfSgntr', date('Y-m-d', $trx['authdate']));
        $mandateinfo -> addChild('AmdmntInd', "false");

        #Set creditor debiting identity information
        $scheme = $transaction -> addChild('CdtrSchmeId');
        $schemeid = $scheme -> addChild('Id');
        $privateid = $schemeid -> addChild('PrvtId');
        $other = $privateid -> addChild('Othr');
        $other -> addChild('Id', $bankdetails['incassant_id']);
        $schemename = $other -> addChild('SchmeNm');
        $schemename -> addChild('Prtry', "SEPA");

        #Set debtor identity and banking information
        $memberagent = $debitinfo -> addChild('DbtrAgt');
        $memberagentid = $memberagent -> addChild('FinInstnId');
        $memberbic = $memberagentid -> addChild('BIC', $trx['bic']);
        $membername = $debitinfo -> addChild('Dbtr');
        $membername -> addChild('Nm', $trx['name']);
        $memberbank = $debitinfo -> addChild('DbtrAcct');
        $memberbankid = $memberbank -> addChild('Id');
        $memberbankid -> addChild('IBAN', $trx['iban']);
        $purpose = $debitinfo -> addChild('Purp');
        $purpose -> addChild('Cd', "OTHR");
        $remitinfo = $debitinfo -> addChild('RmtInf');
        $remitinfo -> addChild('Ustrd', $trx['description']);
    }
}

#Create file from formatted XML dump
$dom = new DOMDocument('1.0');
$dom -> preserveWhiteSpace = FALSE;
$dom -> formatOutput = TRUE;
$dom -> loadXML($doc -> asXML());
$content = $dom -> saveXML();

#Write to file for download and exit
header("Pragma: public");
header("Expires: 0"); // set expiration time
header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
header("Content-Type: application/force-download");
header("Content-Type: application/octet-stream");
header("Content-Type: application/download");
header("Content-Disposition: attachment; filename=".$code.".xml;");
header("Content-Transfer-Encoding: binary");
header("Content-Length: ".strlen($content));
echo $content;
exit(0);
?>
