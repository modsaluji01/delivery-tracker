<?php
/**
 * SimpleXLSX parse PHP class
 * Standalone pure PHP XLSX Parser (Zero Dependencies)
 * Reads standard Excel .xlsx files using PHP ZipArchive and SimpleXML
 */

class SimpleXLSX {

    public static $error = '';
    private $sheets = [];
    private $sharedstrings = [];
    private $sheetNames = [];

    public function __construct($filename = null, $is_data = false) {
        if ($filename !== null) {
            $this->parse($filename, $is_data);
        }
    }

    public static function parse($filename, $is_data = false) {
        $xlsx = new self();
        if ($xlsx->_parse($filename, $is_data)) {
            return $xlsx;
        }
        return false;
    }

    public static function parseError() {
        return self::$error;
    }

    public function rows($sheet_idx = 0) {
        if (!isset($this->sheets[$sheet_idx])) {
            return [];
        }
        return $this->sheets[$sheet_idx];
    }

    private function _parse($filename, $is_data = false) {
        self::$error = '';
        $zip = new ZipArchive();

        if ($is_data) {
            $temp_file = tempnam(sys_get_temp_dir(), 'xlsx_');
            file_put_contents($temp_file, $filename);
            $res = $zip->open($temp_file);
        } else {
            $res = $zip->open($filename);
        }

        if ($res !== true) {
            self::$error = 'Unable to open XLSX archive (Zip error code: ' . $res . ')';
            return false;
        }

        // Parse shared strings
        if ($zip->locateName('xl/sharedStrings.xml') !== false) {
            $xml = simplexml_load_string($zip->getFromName('xl/sharedStrings.xml'));
            if ($xml) {
                foreach ($xml->si as $val) {
                    if (isset($val->t)) {
                        $this->sharedstrings[] = (string)$val->t;
                    } elseif (isset($val->r)) {
                        $str = '';
                        foreach ($val->r as $r) {
                            $str .= (string)$r->t;
                        }
                        $this->sharedstrings[] = $str;
                    } else {
                        $this->sharedstrings[] = '';
                    }
                }
            }
        }

        // Parse sheet list
        if ($zip->locateName('xl/workbook.xml') !== false) {
            $xml = simplexml_load_string($zip->getFromName('xl/workbook.xml'));
            if ($xml && isset($xml->sheets->sheet)) {
                foreach ($xml->sheets->sheet as $s) {
                    $this->sheetNames[] = (string)$s['name'];
                }
            }
        }

        // Read first sheet (xl/worksheets/sheet1.xml)
        $sheetFiles = ['xl/worksheets/sheet1.xml', 'xl/worksheets/sheet0.xml'];
        $found = false;
        foreach ($sheetFiles as $sf) {
            if ($zip->locateName($sf) !== false) {
                $this->parseSheet($zip->getFromName($sf));
                $found = true;
                break;
            }
        }

        if (!$found) {
            // Search any worksheet xml
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if (preg_match('/xl\/worksheets\/sheet\d+\.xml/i', $stat['name'])) {
                    $this->parseSheet($zip->getFromName($stat['name']));
                    $found = true;
                    break;
                }
            }
        }

        $zip->close();
        if ($is_data && isset($temp_file)) {
            @unlink($temp_file);
        }

        if (!$found) {
            self::$error = 'No worksheets found in XLSX file';
            return false;
        }

        return true;
    }

    private function parseSheet($xml_data) {
        $xml = simplexml_load_string($xml_data);
        if (!$xml || !isset($xml->sheetData->row)) {
            $this->sheets[0] = [];
            return;
        }

        $rows = [];
        foreach ($xml->sheetData->row as $row) {
            $row_cells = [];
            $current_col = 0;

            foreach ($row->c as $cell) {
                $r = (string)$cell['r'];
                $col_idx = $this->columnLetterToIndex($r);

                // Fill gaps in columns
                while ($current_col < $col_idx) {
                    $row_cells[] = '';
                    $current_col++;
                }

                $t = (string)$cell['t'];
                $v = isset($cell->v) ? (string)$cell->v : '';

                if ($t === 's' && isset($this->sharedstrings[(int)$v])) {
                    $val = $this->sharedstrings[(int)$v];
                } elseif ($t === 'inlineStr' && isset($cell->is->t)) {
                    $val = (string)$cell->is->t;
                } else {
                    $val = $v;
                }

                $row_cells[] = trim($val);
                $current_col++;
            }

            $rows[] = $row_cells;
        }

        $this->sheets[0] = $rows;
    }

    private function columnLetterToIndex($cell_ref) {
        preg_match('/^([A-Z]+)(\d+)$/i', $cell_ref, $matches);
        if (!$matches) {
            return 0;
        }
        $col_letters = strtoupper($matches[1]);
        $idx = 0;
        $len = strlen($col_letters);
        for ($i = 0; $i < $len; $i++) {
            $idx = $idx * 26 + (ord($col_letters[$i]) - ord('A') + 1);
        }
        return $idx - 1;
    }
}
