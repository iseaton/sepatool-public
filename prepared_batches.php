<?php
$page = "Prepared Batches";
require('config.php');

#Get table controls from URL
$search = $_GET['searchitem'];
$orderby = $_GET['orderby'];
$direction = $_GET['direction'];
$interval = empty($_GET['interval']) ? 10 : $_GET['interval'];
$index = empty($_GET['index']) ? 0 : $_GET['index'];

include('header.php');
include('navbar.php');
?>
<div id="content">
    <form name="search_sort" action="prepared_batches.php">
        <input type="text" name="searchitem" placeholder="Search..." value="<?php echo $search; ?>">
        <input type="submit" value="Search">
        sort by:
        <select name="orderby" onchange="this.form.submit()">
            <option value="creationdate"<?php if ($orderby == 'creationdate') echo ' selected'; ?>>creation date</option>
            <option value="senddate"<?php if ($orderby == 'senddate') echo ' selected'; ?>>send date</option>
            <option value="description"<?php if ($orderby == 'description') echo ' selected'; ?>>fixed description</option>
        </select>
        <select name="direction" onchange="this.form.submit()">
            <option value="desc"<?php if ($direction == 'desc') echo ' selected'; ?>>descending</option>
            <option value="asc"<?php if ($direction == 'asc') echo ' selected'; ?>>ascending</option>
        </select>
        number of results:
        <select name="interval" onchange="this.form.submit()">
            <option value="5"<?php if ($interval == 5) echo ' selected'; ?>>5</option>
            <option value="10"<?php if ($interval == 10) echo ' selected'; ?>>10</option>
            <option value="50"<?php if ($interval == 50) echo ' selected'; ?>>50</option>
        </select>
    </form>
    <table class="datatable">
        <tr>
            <td width="12%">Creation Date</td>
            <td width="12%">Send Date</td>
            <td width="35%">Description</td>
            <td width="20%">Code</td>
            <td width="8%">Transactions</td>
            <td width="13%">Total</td>
        </tr>
        <?php

        #Create base SQL query
        $qstr = 'SELECT b.*, COUNT(t.id) as count, COALESCE(SUM(t.charge),0) as total FROM batches b LEFT JOIN transactions t ON t.batchid=b.id WHERE b.senddate IS NOT NULL';
        $qlen = strlen($qstr);
        $binds = [];

        #Add search term to query
        if ($search) {
            $qstr .= ' AND (';
            $qstr .= 'b.description LIKE :srch OR ';
            $qstr .= 'b.code LIKE :srch)';
            array_push($binds, [':srch', '%'.$search.'%', PDO::PARAM_STR]);
        }

        #Get count of entries in table
        $stmt = $db -> prepare('SELECT COUNT(*) FROM batches b WHERE b.senddate IS NOT NULL'.substr($qstr, $qlen));
        foreach ($binds as $bind) {
            $stmt -> bindValue($bind[0], $bind[1], $bind[2]);
        }
        $stmt -> execute();
        $entrycount = $stmt -> fetchColumn();

        #Group by batch ID
        $qstr .= ' GROUP BY b.id';

        #Order by selected column in selected direction
        $qstr .= ' ORDER BY';
        $choices = array('b.creationdate' => "creationdate",
                         'b.senddate' => "senddate",
                         'b.description' => "description");
        $idx = array_search($orderby, $choices);
        if ($idx) {
            $qstr .= ' '.$idx;
            $qstr .= $direction == 'asc' ? ' ASC' : ' DESC';
            $qstr .= ',';
        }
        $qstr .= ' b.creationdate DESC';

        #Limit number of results to selected option
        $qstr .= ' LIMIT :int';
        array_push($binds, [':int', $interval, PDO::PARAM_INT]);

        #Skip to result specified by table navigation
        $qstr .= ' OFFSET :ind';
        array_push($binds, [':ind', $index, PDO::PARAM_INT]);

        #Get all batches matching above filters
        $stmt = $db -> prepare($qstr);
        foreach ($binds as $bind) {
            $stmt -> bindValue($bind[0], $bind[1], $bind[2]);
        }
        $stmt -> execute();
        while($batch = $stmt -> fetch()) {

            #Load values from SQL entry for batch
            $id = $batch['id'];
            $code = $batch['code'];
            $creationdate = date('Y-m-d', strtotime($batch['creationdate']));
            $senddate = $batch['senddate'];
            $description = $batch['description'];
            $count = $batch['count'];
            $total = $batch['total'];

            #Display entry as row in table
            echo '<tr onclick="location.href=\'view_prepared_batch.php?id='.$id.'\'">';
            echo '<td>'.$creationdate.'</td>';
            echo '<td>'.$senddate.'</td>';
            echo '<td>'.$description.'</td>';
            echo '<td>'.$code.'</td>';
            echo '<td>'.$count.'</td>';
            echo '<td>€ '.$total.'</td>';
            echo '</tr>';
        }
        ?>
    </table>
    <?php

    #Display table navigation controls if not all results fit on page
    if ($entrycount > $interval) {
        echo '<p class="tablenav">';

        #Create base url for table navigation buttons
        $baseurl = 'prepared_batches.php';
        $baseurl .= '?searchitem='.$search;
        $baseurl .= '&orderby='.($orderby ? $orderby : 'creationdate');
        $baseurl .= '&direction='.($direction ? $direction : 'desc');
        $baseurl .= '&interval='.($interval ? $interval : '10');

        #Display button to go to beginning of table
        if ($index > 0) {
            echo '<a href="'.$baseurl.'&index=0">first</a> ';
        } else {
            echo 'first ';
        }

        #Display button to go to previous page of table
        if ($index > 0) {
            echo '<a href="'.$baseurl.'&index='.max($index-$interval, 0).'">prev</a> ';
        } else {
            echo 'prev ';
        }

        #Display count of entries in table
        echo '<span>'.$entrycount.'</span> ';

        #Display button to go to next page of table
        if ($index < max($entrycount-$interval, 0)) {
            echo '<a href="'.$baseurl.'&index='.min($index+$interval, $entrycount-$interval).'">next</a> ';
        } else {
            echo 'next ';
        }

        #Display button to go to last page of table
        if ($index < max($entrycount-$interval, 0)) {
            echo '<a href="'.$baseurl.'&index='.($entrycount-$interval).'">last</a>';
        } else {
            echo 'last';
        }
        echo '</p>';
    }
    ?>
</div>
<?php
include('footer.php');
?>
