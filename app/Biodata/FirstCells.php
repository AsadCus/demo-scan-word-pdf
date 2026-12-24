<?php

namespace App\Biodata;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;

class FirstCells implements IReadFilter
{
    public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
    {
        return $row <= 500 && Coordinate::columnIndexFromString($columnAddress) <= 40;
    }
}
