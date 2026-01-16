<?php
$page = "Members";
require('config.php');

#Get table controls from URL
$search = $_GET['searchitem'];
$orderby = $_GET['orderby'];
$direction = $_GET['direction'];
$interval = empty($_GET['interval']) ? 10 : $_GET['interval'];
$index = empty($_GET['index']) ? 0 : $_GET['index'];
$groupid = $_GET['group_id'];
$status = $_GET['status'];
$showarch = $_GET['show_archived'] == 'on';

include('header.php');
include('navbar.php');
?>
<div id="content">
    <form name="search_sort" action="members.php">
        <div class="form-filter">
            <span class="form-group">
                <label>Search:</label>
            <input type="search" name="searchitem" placeholder="..." value="<?php echo $search; ?>">
            <input type="submit" value="">
            </span>
            <span class="form-group">
            <label>Sort by:</label>
            <select name="orderby" onchange="this.form.submit()">
                <option value="name"<?php if ($orderby == 'name') echo ' selected'; ?>>name</option>
                <option value="iban"<?php if ($orderby == 'iban') echo ' selected'; ?>>IBAN</option>
                <option value="mandate"<?php if ($orderby == 'mandate') echo ' selected'; ?>>mandate</option>
                <option value="groupname"<?php if ($orderby == 'groupname') echo ' selected'; ?>>group</option>
                <option value="status"<?php if ($orderby == 'status') echo ' selected'; ?>>status</option>
                <option value="charge"<?php if ($orderby == 'charge') echo ' selected'; ?>>charge</option>
            </select>
            <select name="direction" onchange="this.form.submit()">
                <option value="asc"<?php if ($direction == 'asc') echo ' selected'; ?>>ascending</option>
                <option value="desc"<?php if ($direction == 'desc') echo ' selected'; ?>>descending</option>
            </select>
            </span>
            <span class="form-group">
            <label>Show:</label>
            <select name="interval" onchange="this.form.submit()">
                <option value="5"<?php if ($interval == 5) echo ' selected'; ?>>5</option>
                <option value="10"<?php if ($interval == 10) echo ' selected'; ?>>10</option>
                <option value="50"<?php if ($interval == 50) echo ' selected'; ?>>50</option>
                <option value="100"<?php if ($interval == 100) echo ' selected'; ?>>100</option>
                <option value="250"<?php if ($interval == 250) echo ' selected'; ?>>250</option>
                <option value="1000"<?php if ($interval == 1000) echo ' selected'; ?>>1000</option>
            </select>
            </span>
            <span class="form-group">
            <label>Filter by:</label>
            <select name="group_id" onchange="this.form.submit()">
                <option value="0"<?php if ($groupid == 0) echo ' selected'; ?>>- all groups -</option>
                <option value="-1"<?php if ($groupid == -1) echo ' selected'; ?>>- no group -</option>
                <?php
                #Display selection boxes for each group along with its member count
                #$stmt = $db -> query('SELECT g.id, g.name FROM groups g');
                $stmt = $db -> query('SELECT g.id, g.name, COUNT(m.groupid) AS count FROM groups g LEFT JOIN members m ON g.id=m.groupid'.($showarch ? '' : ' WHERE archived IS NULL OR archived<>1').' GROUP BY g.id');
                while($group = $stmt -> fetch()) {
                    echo '<option ';
                    echo $groupid == $group['id'] ? 'selected ' : '';
                    echo $group['count'] == 0 ? 'disabled ' : ' ';
                    echo 'value="'.$group['id'].'">';
                    echo $group['name'].' (members: '.$group['count'].')';
                    echo '</option>';
                }
                ?>
            </select>
            <select name="status" onchange="this.form.submit()">
                <option value="0"<?php if ($status == 0) echo ' selected'; ?>>all statuses</option>
                <option value="1"<?php if ($status == 1) echo ' selected'; ?>>first</option>
                <option value="2"<?php if ($status == 2) echo ' selected'; ?>>recurring</option>
                <option value="3"<?php if ($status == 3) echo ' selected'; ?>>last</option>
                <option value="4"<?php if ($status == 4) echo ' selected'; ?>>one-off</option>
            </select>
            </span>
            <?php

            #Show view archived checkbox if archived entries exist
            $count = $db -> query('SELECT COUNT(*) FROM members WHERE archived=1') -> fetchColumn();
            if ($count) {
                echo '<span style="float:right">';
                echo '<label>show '.$count.' archived entr';
                echo $count > 1 ? 'ies' : 'y';
                echo '</label>';
                echo '<input type="checkbox" name="show_archived" onchange="this.form.submit()"';
                echo $showarch ? ' checked>' : '>';
                echo '</span>';
            }
            ?>
        </div>
        <table class="datatable indexed multi-select">
            <tr>
                <td width="2%">#</td>
                <td width="2%">
                    <input type="checkbox" name="select_all" onclick="selectAllCheckboxes()">
                </td>
                <td width="16%">Name</td>
                <td width="13%">IBAN</td>
                <td width="20%">Description</td>
                <td width="15%">Group</td>
                <td width="8%">Charge</td>
                <td width="10%">Status</td>
                <td width="12%">History</td>
            </tr>
            <?php

            #Create base SQL query
            $qstr = 'SELECT m.id, m.name, m.iban, m.description, m.charge, m.authtype, m.archived, g.name AS groupname, COUNT(t.id) AS history FROM members m LEFT JOIN groups g ON m.groupid=g.id LEFT JOIN transactions t ON m.id=t.memberid AND t.senddate IS NOT NULL';
            $qlen = strlen($qstr);
            $binds = [];

            #Filter by group
            if ($groupid == -1) {
                $qstr .= ' WHERE m.groupid IS NULL';
            } elseif ($groupid > 0) {
                $qstr .= ' WHERE m.groupid=:gp';
                array_push($binds, [':gp', $groupid, PDO::PARAM_INT]);
            }

            #Filter by authorization type
            if ($status) {
                $qstr .= $groupid ? ' AND' : ' WHERE';
                $qstr .= ' m.authtype=:stat';
                array_push($binds, [':stat', $status, PDO::PARAM_STR]);
            }

            #Show archived entries
            if (!$showarch) {
                $qstr .= $groupid || $status ? ' AND' : ' WHERE';
                $qstr .= ' m.archived=0';
            }

            #Add search term to query
            if ($search) {
                $qstr .= $groupid || $status || !$showarch ? ' AND (' : ' WHERE (';
                $qstr .= 'm.name LIKE :srch OR ';
                $qstr .= 'm.iban LIKE :srch OR ';
                $qstr .= 'm.description LIKE :srch OR ';
                $qstr .= 'g.name LIKE :srch)';
                array_push($binds, [':srch', '%'.$search.'%', PDO::PARAM_STR]);
            }

            #Get count of entries in table
            $stmt = $db -> prepare('SELECT COUNT(*) FROM members m LEFT JOIN groups g ON m.groupid=g.id'.substr($qstr, $qlen));
            foreach ($binds as $bind) {
                $stmt -> bindValue($bind[0], $bind[1], $bind[2]);
            }
            $stmt -> execute();
            $entrycount = $stmt -> fetchColumn();

            #Group by member ID
            $qstr .= ' GROUP BY m.id';

            #Order by selected column in selected direction
            $qstr .= ' ORDER BY';
            $choices = array('m.name' => "name",
                             'm.iban' => "iban",
                             'm.mandate' => "mandate",
                             'g.name' => "groupname",
                             'm.authtype' => "status",
                             'm.charge' => "charge");
            $idx = array_search($orderby, $choices);
            if ($idx) {
                $qstr .= ' '.$idx;
                $qstr .= $direction == 'desc' ? ' DESC' : ' ASC';
                $qstr .= ',';
            }
            $qstr .= ' m.name ASC';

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
            $count = $index;
            while($member = $stmt -> fetch()) {

                #Load values from SQL entry for batch
                $id = $member['id'];
                $name = $member['name'];
                $iban = $member['iban'];
                $description = $member['description'];
                $charge = $member['charge'];
                $authtype = $member['authtype'];
                $archived = $member['archived'];
                $group = $member['groupname'];
                $history = $member['history'];

                #Display entry as row in table
                echo '<tr onclick="location.href=\'edit_member.php?id='.$id.'\'"';
                echo $archived ? ' class="archived">' : '>';
                echo '<td>'.++$count.'</td>';
                echo '<td onclick="event.stopPropagation()">';
                echo '<input type="checkbox" name="select_row[]" value="'.$id.'"';
                echo $archived ? ' disabled>' : '>';
                echo '</td>';
                echo '<td>'.$name.'</td>';
                echo '<td>'.$iban.'</td>';
                echo '<td>'.($description ?: '<i>No description</i>').'</td>';
                echo '<td>'.$group.'</td>';
                echo '<td>€ '.$charge.'</td>';
                echo '<td>'.authtype_to_string($authtype).'</td>';
                echo '<td onclick="event.stopPropagation()';
                if ($history > 0) {
                    echo ';location.href=\'view_history?id='.$id.'\'"';
                    echo ' style="text-decoration:underline">';
                    echo $history.' debit';
                    if ($history > 1) echo 's';
                } else {
                    echo '" style="cursor:auto">';
                    echo 'no history';
                }
                echo '</td>';
                echo '</tr>';
            }
            ?>
        </table>
        <?php

        #Display table navigation controls if not all results fit on page
        if ($entrycount > $interval) {
            echo '<p class="tablenav">';

            #Create base url for table navigation buttons
            $baseurl = 'members.php';
            $baseurl .= '?searchitem='.$search;
            $baseurl .= '&orderby='.($orderby ? $orderby : 'name');
            $baseurl .= '&direction='.($direction ? $direction : 'asc');
            $baseurl .= '&interval='.($interval ? $interval : '10');
            $baseurl .= '&group_id='.($groupid ? $groupid : '0');
            $baseurl .= '&status='.($status ? $status : '0');
            $baseurl .= $showarch ? '&show_archived=on' : '';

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
    </form>
    <input type="button" value="Add Member" onclick="location.href='add_member.php'">
    <input type="button" value="Export to CSV" onclick="location.href='download_members_csv.php'">
    <input type="button" value="Make Debit For Selected Members" onclick="doForSelected('make_debit')">
    <input type="button" value="Delete Selected Members" onclick="doForSelected('delete')">
    <form name="modify_values">
        <table>
            <tr>
                <td>Set status of all selected members to</td>
                <td>
                    <select name="new_status">
                        <option value="0">- don't change -</option>
                        <option value="1">first debit</option>
                        <option value="2">recurring debit</option>
                        <option value="3">final debit</option>
                        <option value="4">one-off debit</option>
                    </select>
                </td>
            </tr>
            <tr>
                <td>Place all selected members in group</td>
                <td>
                    <select name="new_group">
                        <option value="0">- don't change -</option>
                        <?php
                        #Display selection boxes for each group
                        $stmt = $db -> query('SELECT id, name FROM groups');
                        while($row = $stmt -> fetch()) {
                            echo '<option value="'.$row['id'].'"';
                            echo $groupid == $row['id'] ? ' selected>' : '>';
                            echo $row['name'];
                            echo '</option>';
                        }
                        ?>
                    </select>
                </td>
            </tr>
            <tr>
                <td>Change the standard charge for all selected members to</td>
                <td>
                    <input type="text" name="new_charge">
                    Leave empty if no change
                </td>
            </tr>
        </table>
        <input type="button" value="Make Changes" onclick="doForSelected('modify')">
    </form>
</div>
<?php
include('footer.php');
?>
