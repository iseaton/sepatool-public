<?php
$page = "Groups";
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
    <form name="search_sort" action="groups.php">
        <input type="text" name="searchitem" placeholder="Search..." value="<?php echo $search; ?>">
        <input type="submit" value="Search">
        sort by:
        <select name="orderby" onchange="this.form.submit()">
            <option value="name"<?php if ($orderby == 'name') echo ' selected'; ?>>name</option>
            <option value="description"<?php if ($orderby == 'description') echo ' selected'; ?>>description</option>
        </select>
        <select name="direction" onchange="this.form.submit()">
            <option value="asc"<?php if ($direction == 'asc') echo ' selected'; ?>>ascending</option>
            <option value="desc"<?php if ($direction == 'desc') echo ' selected'; ?>>descending</option>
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
            <td width="30%">Name</td>
            <td width="40%">Fixed Description</td>
            <td width="15%">Default Charge</td>
            <td width="15%">Members</td>
        </tr>
        <?php

        #Create base SQL query
        $qstr = 'SELECT g.id, g.name, g.description, g.charge, COUNT(m.id) as count FROM groups g LEFT JOIN members m ON m.groupid=g.id';
        $qlen = strlen($qstr);
        $binds = [];

        #Add search term to query
        if ($search) {
            $qstr .= ' WHERE (';
            $qstr .= 'g.name LIKE :srch OR ';
            $qstr .= 'g.description LIKE :srch)';
            array_push($binds, [':srch', '%'.$search.'%', PDO::PARAM_STR]);
        }

        #Get count of entries in table
        $stmt = $db -> prepare('SELECT COUNT(*) FROM groups g'.substr($qstr, $qlen));
        foreach ($binds as $bind) {
            $stmt -> bindValue($bind[0], $bind[1], $bind[2]);
        }
        $stmt -> execute();
        $entrycount = $stmt -> fetchColumn();

        #Group by group ID
        $qstr .= ' GROUP BY g.id';

        #Order by selected column in selected direction
        $qstr .= ' ORDER BY';
        $choices = array('g.name' => "name",
                         'g.description' => "description");
        $idx = array_search($orderby, $choices);
        if ($idx) {
            $qstr .= ' '.$idx;
            $qstr .= $direction == 'desc' ? ' DESC' : ' ASC';
            $qstr .=',';
        }
        $qstr .= ' g.name ASC';

        #Limit number of results to selected option
        $qstr .= ' LIMIT :int';
        array_push($binds, [':int', $interval, PDO::PARAM_INT]);

        #Skip to result specified by table navigation
        $qstr .= ' OFFSET :ind';
        array_push($binds, [':ind', $index, PDO::PARAM_INT]);

        #Get all groups matching above filters
        $stmt = $db -> prepare($qstr);
        foreach ($binds as $bind) {
            $stmt -> bindValue($bind[0], $bind[1], $bind[2]);
        }
        $stmt -> execute();
        while($group = $stmt -> fetch()) {

            #Load values from SQL entry for group
            $id = $group['id'];
            $name = $group['name'];
            $description = $group['description'];
            $charge = $group['charge'];
            $count = $group['count'];

            #Display entry as row in table
            echo '<tr onclick="location.href=\'edit_group.php?id='.$id.'\'">';
            echo '<td>'.$name.'</td>';
            echo '<td>'.$description.'</td>';
            echo '<td>€ '.$charge.'</td>';
            echo '<td>'.$count.'</td>';
            echo '</tr>';
        }
        ?>
    </table>
    <?php

    #Display table navigation controls if not all results fit on page
    if ($entrycount > $interval) {
        echo '<p class="tablenav">';

        #Create base url for table navigation buttons
        $baseurl = 'groups.php';
        $baseurl .= '?searchitem='.$search;
        $baseurl .= '&orderby='.($orderby ? $orderby : 'name');
        $baseurl .= '&direction='.($direction ? $direction : 'asc');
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
    <input type="button" value="Add Group" onclick="location.href='add_group.php'">
</div>
<?php
include('footer.php');
?>
