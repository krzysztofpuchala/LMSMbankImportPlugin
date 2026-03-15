<?php

// 1 - włączone szukania, 0 - wyłączone szukania
define("SZUKAJDANE", 1);
define("SZUKAJID", 1);

header("Content-type: text/html; charset=utf-8");

if (isset($_FILES['file']) && is_uploaded_file($_FILES['file']['tmp_name']) && $_FILES['file']['size']) {
    $file = file($_FILES['file']['tmp_name']);
    $ln = (int)($_POST['number'] ?? 1) - 1;
} elseif (isset($_FILES['file'])) {
    switch ($_FILES['file']['error']) {
        case 1:
        case 2:
            $error['file'] = trans('File is too large.');
            break;
        case 3:
            $error['file'] = trans('File upload has finished prematurely.');
            break;
        case 4:
            $error['file'] = trans('Path to file was not specified.');
            break;
        default:
            $error['file'] = trans('Problem during file upload.');
            break;
    }
}

//-----------------------------------------------
// Wyszukiwanie przelewów

$array = array();
$ln = (int)($_POST['number'] ?? 1) - 1;

// Upload pliku
$backup_dir = SYS_DIR . DIRECTORY_SEPARATOR . 'backups' . DIRECTORY_SEPARATOR . 'import';
move_uploaded_file($_FILES['file']['tmp_name'], $backup_dir . DIRECTORY_SEPARATOR . $_FILES['file']['name']);

// Czytanie pliku
$plik = $backup_dir . DIRECTORY_SEPARATOR . $_FILES['file']['name'];
$i = 0;
$uchwyt = fopen($plik, 'rb');
while (!feof($uchwyt)) {
    $linia = fgets($uchwyt);
    $array[$i] = strtoupper(iconv("windows-1250", "UTF-8", $linia));
    $i++;
}
fclose($uchwyt);

// Usuwanie początku
$g = count($array);
for ($i = 0; $i <= 36; $i++) {
    unset($array[$i]);
}

// Usuwanie końca
for ($i = $g - 5; $i <= $g; $i++) {
    unset($array[$i]);
}

// Wyrzucanie średników
foreach (array_keys($array) as $i) {
    if (!isset($array[$i])) {
        continue;
    }
    $array[$i] = str_replace(';";"', '";"', $array[$i]);
    $parts = explode(';"', $array[$i]);
    $parts[1] = isset($parts[1]) ? str_replace(';', ',', $parts[1]) : '';
    $array[$i] = implode(';"', $parts);
}

// Tworzenie tablicy
$i = 0;
$arrays = array();
foreach ($array as $a) {
    $arrays[$i] = explode(";", $a);
    $arrays[$i]['numer'] = $ln + $i;
    $i++;
}
$array = $arrays;

// Szukanie przelewów przychodzących
foreach ($array as $i => $row) {
    $typ = $row[2] ?? '';
    $is_incoming = strpos($typ, 'PRZYCHODZĄCY') !== false
        || strpos($typ, 'PRZYCH.') !== false
        || strpos($typ, 'UZNANIE') !== false;
    // Pomijamy techniczne odpisy VAT split payment (same wychodzące)
    $is_vat_out = strpos($typ, 'VAT WYCHODZ') !== false;
    if (!$is_incoming || $is_vat_out) {
        unset($array[$i]);
    }
}

// Tworzenie tablicy poprawnej
$i = 0;
$arrays = array();
foreach ($array as $a) {
    $arrays[$i] = $a;
    $i++;
}
$array = $arrays;

// Ujednolicenie
$g = count($array);
for ($i = 0; $i <= $g - 1; $i++) {
    $array[$i][3] = str_replace('"', '', $array[$i][3]);
    $array[$i][3] = str_replace('  ', '', $array[$i][3]);
    $array[$i][4] = str_replace('"', '', $array[$i][4]);
    $array[$i]['cash'] = str_replace(',', '.', str_replace(' ', '', $array[$i][6]));
    $array[$i]['date'] = $array[$i][1];
    $array[$i][5] = substr($array[$i][5], 0, -2);
    $array[$i]['name'] = $array[$i][4] . ' ' . $array[$i][3];

    $array[$i]['name'] = preg_replace("/'/", '', $array[$i]['name']);
    $array[$i]['name'] = preg_replace('/"/', '', $array[$i]['name']);
    $array[$i]['name'] = str_replace('ID: ', 'ID:', $array[$i]['name']);
    $array[$i]['name'] = str_replace(' \\', '\\', $array[$i]['name']);
    $array[$i]['name'] = str_replace(' /', '/', $array[$i]['name']);

    unset($array[$i][0], $array[$i][1], $array[$i][2], $array[$i][3],
          $array[$i][4], $array[$i][5], $array[$i][6], $array[$i][7], $array[$i][8]);
}

//----------------------------------------------------------
// Przeszukiwanie po numerze faktury /LMS/

$errore = array();
$i = 0;
$o = 0;

foreach ($array as $s) {
    $i++;
    if (strpos($s['name'], '/LMS/') == true || strpos($s['name'], '\LMS') == true) {
        $o++;
        $sz = strpos($s['name'], '/LMS/');
        if ($sz == false) {
            $sz = strpos($s['name'], '\LMS');
        }

        $rok = substr($s['name'], $sz + 5, 4);
        $fak = substr($s['name'], 0, $sz);
        $tok = strtok($fak, ". |-_+;<>,*!@#$%:^&()=/\\//ABCDEFGHIJKLMNOPRSTWYXVZabcdefghijklmnoprstwyzxęąćółśćżźńĄĘĆÓŁŚĆŻŹŃ");
        while ($tok !== false) {
            $aa = $tok;
            $tok = strtok(". |-_+;<>,*!@#$%:^&()=/\\//ABCDEFGHIJKLMNOPRSTWYVXZabcdefghijklmnoprstwyzxęąćółśćżźńĄĘĆÓŁŚĆŻŹŃ");
        }

        $id_fak = $aa;

        $c_id = $DB->GetOne(
            'SELECT customerid FROM documents WHERE number=? AND DATE_FORMAT(FROM_UNIXTIME(cdate), "%Y")=?',
            array($id_fak, $rok)
        );

        $c = $DB->GetOne('SELECT name FROM customers WHERE id=?', array($c_id))
           . ' '
           . $DB->GetOne('SELECT lastname FROM customers WHERE id=?', array($c_id));

        $DB->Execute(
            'INSERT INTO cashimport (date, value, customer, customerid, description, hash, closed) VALUES (?,?,?,?,?,?,?)',
            array(strtotime($s['date']), $s['cash'], $c, $c_id, $s['numer'] . '-1 - ' . $s['name'], $s['numer'], 0)
        );
    } else {
        $errors[$i]['id'] = $i;
        $errors[$i]['date'] = $s['date'];
        $errors[$i]['title'] = $s['name'];
        $errors[$i]['cash'] = $s['cash'];
        $errors[$i]['numer'] = $s['numer'];
    }
}

$jeden_a = $o;

//-------------------------------------------------------
// Przeszukiwanie po ID

$error = array();
$i = 0;
$d = 0;

if (SZUKAJID) {
    foreach ($errors as $a) {
        $i++;
        $zap = strpos($a['title'], 'ID:');
        if ($zap !== false) {
            $d++;
            $c_id = substr($a['title'], $zap + 3, 4);
            $c = $DB->GetOne('SELECT name FROM customers WHERE id=?', array($c_id))
               . ' '
               . $DB->GetOne('SELECT lastname FROM customers WHERE id=?', array($c_id));

            $DB->Execute(
                'INSERT INTO cashimport (date, value, customer, customerid, description, hash, closed) VALUES (?,?,?,?,?,?,?)',
                array(strtotime($a['date']), $a['cash'], $c, $c_id, $a['numer'] . '-4 - ' . $a['title'], $a['numer'], 0)
            );
        } else {
            $errore[$i]['id'] = $i;
            $errore[$i]['date'] = $a['date'];
            $errore[$i]['title'] = $a['title'];
            $errore[$i]['cash'] = $a['cash'];
            $errore[$i]['numer'] = $a['numer'];
        }
    }
}

$cztery_a = $d;

//-------------------------------------------------------
// Przeszukiwanie po numerze faktury z tytułu przelewu

define('SZUKAJFAKTURE', 1);

$error_fak = array();
$i = 0;
$e = 0;

if (SZUKAJFAKTURE) {
    foreach ($errore as $a) {
        $i++;
        $matched = false;
        $fak_num = null;
        $fak_rok = null;

        // Format split payment: /INV/NR/MM/RRRR/
        if (preg_match('#/INV/(\d+)/(\d{2})/(\d{4})#i', $a['title'], $m)) {
            $fak_num = $m[1];
            $fak_rok = $m[3];
        // Format: FAKTURA NR NN/MM/RRRR
        } elseif (preg_match('#FAKTURA\s+NR\s+(\d+)/(\d{2})/(\d{4})#i', $a['title'], $m)) {
            $fak_num = $m[1];
            $fak_rok = $m[3];
        // Format: NN/MM/RRRR gdziekolwiek w tytule
        } elseif (preg_match('#\b(\d+)/(\d{2})/(\d{4})\b#', $a['title'], $m)) {
            $fak_num = $m[1];
            $fak_rok = $m[3];
        }

        if ($fak_num !== null) {
            $c_id = $DB->GetOne(
                'SELECT customerid FROM documents WHERE number=? AND DATE_FORMAT(FROM_UNIXTIME(cdate), "%Y")=?',
                array($fak_num, $fak_rok)
            );
            if ($c_id) {
                $e++;
                $matched = true;
                $c = $DB->GetOne('SELECT name FROM customers WHERE id=?', array($c_id))
                   . ' '
                   . $DB->GetOne('SELECT lastname FROM customers WHERE id=?', array($c_id));
                $DB->Execute(
                    'INSERT INTO cashimport (date, value, customer, customerid, description, hash, closed) VALUES (?,?,?,?,?,?,?)',
                    array(strtotime($a['date']), $a['cash'], $c, $c_id, $a['numer'] . '-5 - ' . $a['title'], $a['numer'], 0)
                );
            }
        }

        if (!$matched) {
            $error_fak[$i] = $a;
        }
    }
} else {
    $error_fak = $errore;
}

$piec_a = $e;
$errore = $error_fak;

//-------------------------------------------------------
// Przeszukiwanie po imieniu i nazwisku

$customers = $DB->GetAll('SELECT lastname, name, id FROM customers WHERE lastname != "" AND name != ""');
$ln = 0;
$f = 0;
$errors = array();

foreach ($errore as $a) {
    $ln++;
    $g = 0;

    if (SZUKAJDANE) {
        foreach ($customers as $b) {
            $zap = strpos(strtoupper($a['title']), strtoupper($b['lastname']));
            $zapp = strpos(strtoupper($a['title']), strtoupper($b['name']));

            if ($zap !== false && $zapp !== false) {
                $f++;
                $g++;
                $DB->Execute(
                    'INSERT INTO cashimport (date, value, customer, customerid, description, hash, closed) VALUES (?,?,?,?,?,?,?)',
                    array(strtotime($a['date']), $a['cash'], $b['name'] . ' ' . $b['lastname'], $b['id'], $a['numer'] . '-2 - ' . $a['title'], $a['id'], 0)
                );
            }
        }
    }

    if ($g == 0) {
        $DB->Execute(
            'INSERT INTO cashimport (date, value, customer, customerid, description, hash, closed) VALUES (?,?,?,?,?,?,?)',
            array(strtotime($a['date']), $a['cash'], ' ', null, $a['numer'] . '-3 - ' . $a['title'], $a['numer'], 0)
        );
    }
}

$dwa_a = $f;

//----------------------------------------------
// Statystyki

$layout['stat']['add'] = $jeden_a + $dwa_a + $cztery_a + $piec_a;
$layout['stat']['all'] = count($array);
$layout['stat']['del'] = count($array) - ($jeden_a + $dwa_a + $cztery_a + $piec_a);
$layout['stat']['1a'] = $jeden_a;
$layout['stat']['2a'] = $dwa_a;
$layout['stat']['4a'] = $cztery_a;
$layout['stat']['5a'] = $piec_a;

include(PLUGINS_DIR . DIRECTORY_SEPARATOR . LMSMbankImportPlugin::PLUGIN_DIRECTORY_NAME
    . DIRECTORY_SEPARATOR . 'modules' . DIRECTORY_SEPARATOR . 'cashimportmbank.php');
die;
