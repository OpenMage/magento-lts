<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Varien_File
 */

/**
 * Csv parse
 */
class Varien_File_Csv
{
    protected $_lineLength = 0;

    protected $_delimiter = ',';

    protected $_enclosure = '"';

    protected $_escape = '\\';

    /**
     * Set max file line length
     *
     * @param  int   $length
     * @return $this
     */
    public function setLineLength($length)
    {
        $this->_lineLength = $length;
        return $this;
    }

    /**
     * Set CSV column delimiter
     *
     * @param  string $delimiter
     * @return $this
     */
    public function setDelimiter($delimiter)
    {
        $this->_delimiter = $delimiter;
        return $this;
    }

    /**
     * Set CSV column value enclosure
     *
     * @param  string $enclosure
     * @return $this
     */
    public function setEnclosure($enclosure)
    {
        $this->_enclosure = $enclosure;
        return $this;
    }

    /**
     * Retrieve CSV file data as array
     *
     * @param  string $file
     * @return array
     */
    public function getData($file)
    {
        $data = [];
        if (!file_exists($file)) {
            throw new Exception('File "' . $file . '" do not exists');
        }

        $fh = fopen($file, 'r');
        if (!is_resource($fh)) {
            throw new Exception('Cannot open file "' . $file . '"');
        }

        while ($rowData = fgetcsv($fh, $this->_lineLength, $this->_delimiter, $this->_enclosure, $this->_escape)) {
            $data[] = $rowData;
        }

        fclose($fh);
        return $data;
    }

    /**
     * Retrieve CSV file data as pairs
     *
     * @param  string $file
     * @param  int    $keyIndex
     * @param  int    $valueIndex
     * @return array
     */
    public function getDataPairs($file, $keyIndex = 0, $valueIndex = 1)
    {
        $data = [];
        $csvData = $this->getData($file);
        foreach ($csvData as $rowData) {
            if (isset($rowData[$keyIndex])) {
                $data[$rowData[$keyIndex]] = $rowData[$valueIndex] ?? null;
            }
        }

        return $data;
    }

    /**
     * Saving data row array into file
     *
     * @param  string $file
     * @param  array  $data
     * @return $this
     */
    public function saveData($file, $data)
    {
        $fh = fopen($file, 'w');
        if (!is_resource($fh)) {
            throw new Exception('Cannot open file "' . $file . '"');
        }

        foreach ($data as $dataRow) {
            $this->fputcsv($fh, $dataRow, $this->_delimiter, $this->_enclosure);
        }

        fclose($fh);
        return $this;
    }

    public function fputcsv(&$handle, $fields = [], $delimiter = ',', $enclosure = '"')
    {
        $str = '';
        $escape_char = '\\';
        foreach ($fields as $value) {
            if (str_contains($value, $delimiter)
                || str_contains($value, $enclosure)
                || str_contains($value, "\n")
                || str_contains($value, "\r")
                || str_contains($value, "\t")
                || str_contains($value, ' ')
            ) {
                $str2 = $enclosure;
                $escaped = 0;
                $len = strlen($value);
                for ($i = 0; $i < $len; $i++) {
                    if ($value[$i] == $escape_char) {
                        $escaped = 1;
                    } elseif (!$escaped && $value[$i] == $enclosure) {
                        $str2 .= $enclosure;
                    } else {
                        $escaped = 0;
                    }

                    $str2 .= $value[$i];
                }

                $str2 .= $enclosure;
                $str .= $str2 . $delimiter;
            } else {
                $str .= $enclosure . $value . $enclosure . $delimiter;
            }
        }

        $str = substr($str, 0, -1);
        $str .= "\n";
        return fwrite($handle, $str);
    }
}
