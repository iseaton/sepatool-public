<?php

function validate_iban($iban) {

    $lenfile = file_get_contents("iban_lengths.json");
    $ibanlens = json_decode($lenfile, TRUE);

    if (strlen($iban) != $ibanlens[substr($iban, 0, 2)]) {
        return FALSE;
    }

    $iban = substr($iban, 4) . substr($iban, 0, 4);
    $numeric = "";
    foreach (str_split($iban) as $char) {
        $numeric .= is_numeric($char) ? $char : ord($char)-55;
    }
    $result = bcmod($numeric, 97) == 1;
    return $result;
}

function get_bic($iban) {
    return 'DO NOT USE';
    /*$validator = "https://openiban.com/validate/$iban?getBIC=true";
    $response = curl_get_contents($validator);
    $json = json_decode($response, TRUE);
    return $json['bankData']['bic'];*/
}

function authtype_to_string($authtype) {
    switch ($authtype) {
        case 1:
            return 'FRST';
        case 2:
            return 'RCUR';
        case 3:
            return 'FNAL';
        default:
            return 'OOFF';
    }
}

function string_to_authtype($authtype) {
    switch ($authtype) {
        case 'OOFF':
            return 4;
        case 'FNAL':
            return 3;
        case 'RCUR':
            return 2;
        default:
            return 1;
    }
}

function curl_get_contents($url) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
    curl_setopt($ch, CURLOPT_URL, $url);
    $result = curl_exec($ch);
    curl_close($ch);
    return $result;
}

function detect_csv_delimiter($csvfile, $enclosure) {
    $delimiters = [",", ";", "|", "\t"];
    $counts = [];
    foreach($delimiters as $delimiter) {
        if ($csvline = fgetcsv($csvfile, 0, $delimiter, $enclosure)) {
            $counts[$delimiter] = count($csvline);
            rewind($csvfile);
        } else {
            return FALSE;
        }
    }
    return array_search(max($counts), $counts);
}

function detect_csv_columns($csvrow) {

    $csvrow = array_map('trim', $csvrow);

    $found = [];
    foreach ($csvrow as $idx => $col) {
        $formatted = preg_replace('/\s+/', '', $col);
        $match = preg_match('/^[A-Z]{2}[0-9]{2}[A-Z0-9]{11,20}$/', $formatted);
        if ($match) $found['iban'] = $idx;
    }

    foreach ($csvrow as $idx => $col) {
        if (in_array($idx, $found)) continue;
        $match = preg_match('/^[A-Z]{6}[A-Z0-9]{2}([A-Z0-9]{3})?$/', $col);
        if ($match) $found['bic'] = $idx;
    }

    foreach ($csvrow as $idx => $col) {
        if (in_array($idx, $found)) continue;
        $match = in_array($col, ['FRST','RCUR','FNAL','OOFF']);
        if ($match) $found['authtype'] = $idx;
    }

    foreach ($csvrow as $idx => $col) {
        if (in_array($idx, $found)) continue;
        $formatted = preg_replace('/[\p{Sc}\s]+/', '', $col);
        if (is_numeric($formatted)) {
            if (!$found['charge']) {
                $found['charge'] = $idx;
            } elseif (strpos($formatted, '.') !== FALSE || strpos($formatted, ',') !== FALSE) {
                $found['charge'] = $idx;
            }
        }
    }

    foreach ($csvrow as $idx => $col) {
        if (in_array($idx, $found)) continue;
        if (is_numeric($col)) $found['mandate'] = $idx;
    }

    foreach ($csvrow as $idx => $col) {
        if (in_array($idx, $found)) continue;
        if (strtotime($col)) $found['authdate'] = $idx;
    }

    foreach ($csvrow as $idx => $col) {
        if (in_array($idx, $found)) continue;
        $match = preg_match('/^([0-9]+ [\pL .,\'-]+|[\pL .,\'-]+ [0-9]+)[ a-zA-Z0-9]{3}$/', $col);
        if ($match) $found['place'] = $idx;
    }

    foreach ($csvrow as $idx => $col) {
        if (in_array($idx, $found)) continue;
        $match = !preg_match('/\d/', $col);
        if ($match) {
            $found['name'] = $idx;
            break;
        }
    }

    foreach ($csvrow as $idx => $col) {
        if (in_array($idx, $found)) continue;
        $match = !preg_match('/\d/', $col);
        if ($match) {
            $found['description'] = $idx;
            break;
        }
    }

    return $found;
}
?>
