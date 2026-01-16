<?php
require('config.php');

$delimiter = [",",";","|","\t"][$_POST['delimiter']];
$enclosure = ["\"","'"][(int)$_POST['enclosure']];
$groupid = $_POST['groupid'];
$skipfirst = $_POST['skip_first'];
$ignoreerrors = $_POST['ignore_errors'];
$showerrors = $_POST['show_errors'];

$csvpath = $_SESSION['csv_path'];

if (!$csvpath) {
    header('Location: index.php');
    exit;
}

//POST to SESSION, then SESSION TO SELF
//TODO : CHECK IF POST SUBMIT, if not do this

$content = file_get_contents($csvpath);
file_put_contents($csvpath, str_replace("\xEF\xBB\xBF",'', $content));
$csvfile = @fopen($csvpath, 'r');
if (!isset($delimiter)) $delimiter = detect_csv_delimiter($csvfile, $enclosure);
$firstrow = fgetcsv($csvfile, 0, $delimiter, $enclosure);
$firstrow[0] = trim($firstrow[0], "\\xef\\xbb\\xbf");
$pointer = ftell($csvfile);
$testrow = fgetcsv($csvfile, 0, $delimiter, $enclosure) ?: $firstrow;
fseek($csvfile, $skipfirst ? $pointer : 0);
$coldata = detect_csv_columns($testrow);

if ($_POST) {

    $name = $_POST['name'];
    $place = $_POST['place'];
    $iban = $_POST['iban'];
    $bic = $_POST['bic'];
    $description = $_POST['description'];
    $mandate = $_POST['mandate'];
    $authdate = $_POST['authdate'];
    $charge = $_POST['charge'];
    $authtype = $_POST['status'];

    header('');

} else {

    $name = isset($coldata['name']) ? $coldata['name']+1 : NULL;
    $place = isset($coldata['place']) ? $coldata['place']+1 : NULL;
    $iban = isset($coldata['iban']) ? $coldata['iban']+1 : NULL;
    $bic = isset($coldata['bic']) ? $coldata['bic']+1 : NULL;
    $description = isset($coldata['description']) ? $coldata['description']+1 : NULL;
    $mandate = isset($coldata['mandate']) ? $coldata['mandate']+1 : NULL;
    $authdate = isset($coldata['authdate']) ? $coldata['authdate']+1 : NULL;
    $charge = isset($coldata['charge']) ? $coldata['charge']+1 : NULL;
    $authtype = isset($coldata['authtype']) ? $coldata['authtype']+1 : NULL;

}

$csvlines = [];
$validcount = 0;
while($row = fgetcsv($csvfile, 0, $delimiter, $enclosure)) {
    $valid = $row[$name-1] && $row[$bic-1] && validate_iban($row[$iban-1]);
    $validcount += $valid;
    $row['error'] = !$valid;
    array_push($csvlines, $row);
}

if (isset($_POST['import'])) {
    unlink($_SESSION['csv_path']);
    session_unset();

    foreach ($csvlines as $entry) {

        if ($entry['error']) continue;

        $data[0] = $entry[$name-1];
        $data[1] = $entry[$bic-1];
        $data[2] = $entry[$iban-1];
        $data[3] = $entry[$mandate-1];
        $data[4] = $entry[$authdate-1] ?: strtotime('yesterday');
        $data[5] = $entry[$place-1];
        $data[6] = $entry[$description-1] ?: '';
        $data[7] = $entry[$charge-1];
        $data[8] = string_to_authtype($entry[$authtype-1]);
        $data[9] = $groupid;

        $db -> prepare('INSERT INTO members (name, bic, iban, mandate, authdate, place, description, charge, authtype, groupid) VALUES (?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE name=?, bic=?, iban=?, mandate=?, authdate=?, place=?, description=?, charge=?, authtype=?, groupid=?') -> execute(array_merge($data, $data));

    }

    header('Location: members.php');
    exit;

}

function make_options($columns, $matchvalue) {
    $result = '<option value="0">not specified</option>';
    foreach ($columns as $idx => $value) {
        $result .= '<option value="'.($idx+1).'"';
        $result .= $idx+1 == $matchvalue ? ' selected>' : '>';
        $result .= 'Column '.($idx+1).' ('.$value.')';
        $result .= '</option>';
    }
    return $result;
}

include('header.php');
include('navbar.php');
?>
<div id="content">
    <form action name="upload" method="post">
        <div>
            <table>
                <tr>
                    <td>Name</td>
                    <td>
                        <select name="name" onchange="this.form.submit()">
                            <?php echo make_options($firstrow, $name); ?>
                        </select>
                    </td>
                    <td>Mandate Reference</td>
                    <td>
                        <select name="mandate" onchange="this.form.submit()">
                            <?php echo make_options($firstrow, $mandate); ?>
                        </select>
                    </td>
                </tr>
                <tr>
                    <td>Address</td>
                    <td>
                        <select name="place" onchange="this.form.submit()">
                            <?php echo make_options($firstrow, $place); ?>
                        </select>
                    </td>
                    <td>Authorization Date</td>
                    <td>
                        <select name="authdate" onchange="this.form.submit()">
                            <?php echo make_options($firstrow, $authdate); ?>
                        </select>
                    </td>
                </tr>
                <tr>
                    <td>IBAN</td>
                    <td>
                        <select name="iban" onchange="this.form.submit()">
                            <?php echo make_options($firstrow, $iban); ?>
                        </select>
                    </td>
                    <td>Charge</td>
                    <td>
                        <select name="charge" onchange="this.form.submit()">
                            <?php echo make_options($firstrow, $charge); ?>
                        </select>
                    </td>
                </tr>
                <tr>
                    <td>BIC</td>
                    <td>
                        <select name="bic" onchange="this.form.submit()">
                            <?php echo make_options($firstrow, $bic); ?>
                        </select>
                    </td>
                    <td>Status</td>
                    <td>
                        <select name="status" onchange="this.form.submit()">
                            <?php echo make_options($firstrow, $authtype); ?>
                        </select>
                    </td>
                </tr>
                <tr>
                    <td>Description</td>
                    <td>
                        <select name="description" onchange="this.form.submit()">
                            <?php echo make_options($firstrow, $description); ?>
                        </select>
                    </td>
                    <td colspan="2"></td>
                </tr>
            </table>
        </div>
        <div>
            delimiter
            <select name="delimiter" onchange="this.form.submit()">
                <option value="0"<?php echo $delimiter == "," ? ' selected' : ''; ?>>comma (,)</option>
                <option value="1"<?php echo $delimiter == ";" ? ' selected' : ''; ?>>semicolon (;)</option>
                <option value="2"<?php echo $delimiter == "|" ? ' selected' : ''; ?>>vertical bar (|)</option>
                <option value="3"<?php echo $delimiter == "\t" ? ' selected' : ''; ?>>tab ( )</option>
            </select>
            enclosure
            <select name="enclosure" onchange="this.form.submit()">
                <option value="0"<?php echo $enclosure == "\"" ? ' selected' : ''; ?>>double quotes (")</option>
                <option value="1"<?php echo $enclosure == "'" ? ' selected' : ''; ?>>single quotes (')</option>
            </select>
        </div>
        <p>
            <select name="groupid">
                <option value="0">- no group -</option>
                <?php
                $stmt = $db -> query('SELECT id, name FROM groups');
                while ($group = $stmt -> fetch()) {
                    echo '<option value="'.$group['id'].'"';
                    echo $group['id'] == $groupid ? ' selected>' : '>';
                    echo $group['name'].'</option>';
                }
                ?>
            </select>
        </p>
        <p>
            <input type="checkbox" name="skip_first" onchange="this.form.submit()"<?php echo $skipfirst ? ' checked' : ''; ?>>
            skip first row
            <input type="checkbox" name="ignore_errors" onchange="this.form.submit()"<?php echo $ignoreerrors ? ' checked' : ''; ?>>
            only import valid entries (<?php echo $validcount; ?>)
            <input type="checkbox" name="show_errors" onchange="this.form.submit()"<?php echo $showerrors ? ' checked' : ''; ?>>
            show errors
        </p>
        <div style="height:200px; overflow:scroll">
            <table>
                <tr>
                    <td></td>
                    <td></td>
                    <td>Name</td>
                    <td>Address</td>
                    <td>IBAN</td>
                    <td>BIC</td>
                    <td>Mandate Reference</td>
                    <td>Authorization Date</td>
                    <td>Charge</td>
                    <td>Status</td>
                    <td>Description</td>
                </tr>
                <?php
                foreach ($csvlines as $idx => $row) {
                    if ($row['error']) {
                        echo '<tr>';
                        echo '<td>e</td>';
                    } elseif ($showerrors) {
                        continue;
                    } else {
                        echo '<tr>';
                        echo '<td></td>';
                    }
                    echo '<td>'.($idx+1).'</td>';
                    echo '<td>'.$row[$name-1].'</td>';
                    echo '<td>'.$row[$place-1].'</td>';
                    if (validate_iban($row[$iban-1])) {
                        echo '<td class="valid">'.$row[$iban-1].'</td>';
                    } else {
                        echo '<td class="invalid">'.$row[$iban-1].'</td>';
                    }
                    if ($bic == 0) {
                        echo '<td class="valid">'.get_bic($row[$iban-1]).'</td>';
                    } else {
                        echo '<td>'.$row[$bic-1].'</td>';
                    }
                    echo '<td>'.$row[$mandate-1].'</td>';
                    echo '<td>'.$row[$authdate-1].'</td>';
                    echo '<td>'.$row[$charge-1].'</td>';
                    echo '<td>'.$row[$authtype-1].'</td>';
                    echo '<td>'.$row[$description-1].'</td>';
                    echo '<tr>';
                }
                ?>
            </table>
        </div>
        <?php
        if ($validcount == count($csvlines) || $ignoreerrors) {
            echo '<input type="submit" name="import" value="Submit">';
        } else {
            echo '<input type="submit" name="import" value="Submit" disabled>';
            echo '<p>please correct the entries with errors</p>';
        }
        ?>
    </form>
</div>
<?php
fclose($csvfile);
include('footer.php');
?>
