<?php
$page = "Settings";
require_once('config.php');

#Declare name of settings file
$jsonfilename = "userdata.json";

#Get presets if file exists
if (file_exists($jsonfilename)) {
    $datafile = file_get_contents($jsonfilename);
    $userdata = json_decode($datafile, TRUE);
    $org_name = $userdata['org_name'];
    $address = $userdata['address'];
    $postcode = $userdata['postcode'];
    $city = $userdata['city'];
    $bic = $userdata['bic'];
    $iban = $userdata['iban'];
    $icid = $userdata['incassant_id'];
    $ctype = $userdata['contract_type'];
    $dtype = $userdata['debit_types'];
}

#
if (isset($_POST['submit'])) {

    #Get form field values and overwrite values loaded from JSON
    $org_name = $_POST['org_name'];
    $address = $_POST['address'];
    $postcode = $_POST['postcode'];
    $city = $_POST['city'];
    $bic = $_POST['bic'];
    $iban = $_POST['iban'];
    $icid = $_POST['incassant_id'];
    $ctype = $_POST['contract_type'];
    $dtype = $_POST['debit_types'];

    #Save values into keyed array
    $entrydata = array('org_name' => $org_name,
                       'address' => $address,
                       'postcode' => $postcode,
                       'city' => $city,
                       'bic' => $bic,
                       'iban' => $iban,
                       'incassant_id' => $icid,
                       'contract_type' => $ctype,
                       'debit_types' => $dtype,
                      );

    #Save keyed array as JSON file
    $datafile = fopen($jsonfilename, 'w');
    fwrite($datafile, json_encode($entrydata, JSON_PRETTY_PRINT));
    fclose($datafile);
}

include('header.php');
include('navbar.php');
?>
<div id="content">
    <form name="basic_settings" method="post">
        <table class="formdata">
            <tr>
                <td>Organization Name</td>
                <td>
                    <input type="text" name="org_name" value="<?php echo $org_name; ?>">
                </td>
            </tr>
            <tr>
                <td>Street Address</td>
                <td>
                    <input type="text" name="address" value="<?php echo $address; ?>">
                </td>
            </tr>
            <tr>
                <td>Postcode</td>
                <td>
                    <input type="text" name="postcode" value="<?php echo $postcode; ?>">
                </td>
            </tr>
            <tr>
                <td>City</td>
                <td>
                    <input type="text" name="city" value="<?php echo $city; ?>">
                </td>
            </tr>
            <tr>
                <td>IBAN</td>
                <td>
                    <input type="text" name="iban" value="<?php echo $iban; ?>">
                </td>
            </tr>
            <tr>
                <td>BIC</td>
                <td>
                    <input type="text" name="bic" value="<?php echo $bic; ?>">
                </td>
            </tr>
            <tr>
                <td>Incassant ID</td>
                <td>
                    <input type="text" name="incassant_id" value="<?php echo $icid; ?>">
                </td>
            </tr>
            <tr>
                <td>Contract Type</td>
                <td>
                    <select name="contract_type">
                        <option value="CORE" <?php if ($ctype == "CORE") echo "selected"; ?>>Standard European debit</option>
                        <option value="B2B" <?php if ($ctype == "B2B") echo "selected"; ?>>B2B (Business)</option>
                    </select>
                </td>
            </tr>
            <tr>
                <td>Allowed Debit Types</td>
                <td>
                    <select name="debit_types">
                        <option value="1" <?php if ($ctype == "1") echo "selected"; ?>>Both one-off and recurring debits</option>
                        <option value="2" <?php if ($ctype == "2") echo "selected"; ?>>Only one-off debits</option>
                    </select>
                </td>
            </tr>
        </table>
        <input type="submit" name="submit" value="Submit">
    </form>
</div>
<?php
include('footer.php');
?>
