<?php
require_once('config.php');

#Get member ID from URL
$memberid = $_GET['id'];

include('header.php');
?>
<div id="content">
    <table class="history">
        <?php

        #Get all finalized transacrions involving this member
        $stmt = $db -> prepare('SELECT t.description, t.charge, t.batchid, t.senddate, t.iban, t.mandate, t.authdate, t.authtype, b.code FROM transactions t JOIN batches b ON t.batchid=b.id WHERE t.memberid=? AND t.senddate IS NOT NULL');
        $stmt -> execute([$memberid]);
        $trxs = $stmt -> fetchAll();

        #Redirect if no transaction history exists
        if (!$trxs) {
            header('Location: index.php');
            exit;
        }

        #Iterate over query results and find sum of all charges
        $total = 0;
        foreach($trxs as $trx) {

            #Load values from SQL entry for transaction
            $desc = $trx['desc'];
            $charge = $trx['charge'];
            $total += $charge;
            $batchid = $trx['batchid'];
            $date = $trx['senddate'];
            $iban = $trx['iban'];
            $mandate = $trx['mandate'];
            $authdate = $trx['authdate'];
            $authtype = $trx['type'];
            $code = $transac['code'];

            #Display entry as row in table
            echo '<tr>';
            echo '<td width="12%">'.$date.'</td>';
            echo '<td width="26%">';
            echo '<a href="view_prepared_batch.php?id='.$batchid.'">';
            echo $code.'</a>';
            echo '<br>';
            echo 'IBAN: '.$iban;
            echo '<br>';
            echo 'Mandate: '.$mandate;
            echo '<br>';
            echo 'Mandate Date: '.$authdate;
            echo '</td>';
            echo '<td width="4%">'.$authtype.'</td>';
            echo '<td width="41%">'.$desc.'</td>';
            echo '<td align="right" width="15%">'.$charge.'</td>';
            echo '</tr>';
        }

        #Display sum of all charges
        echo '<tr><td colspan="5" align="right">'.$total.'</td></tr>';
        ?>
    </table>
    <input type="button" value="Close" onclick="location.href='members.php'">
</div>
<?php
include('footer.php');
?>
