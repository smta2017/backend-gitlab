<?php

namespace App\Jobs;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class ErrorsExport implements FromCollection, WithHeadings
{
    protected array $errors;

    public function __construct(array $errors)
    {
        $this->errors = $errors;
    }

    public function collection(): \Illuminate\Support\Collection
    {
        $formattedData = [];

        foreach ($this->errors as $key => $value) {
            if (count($value) > 0) {
                $results = implode("\r\n* ", $value);
                $formattedData[] = ['Row Id' => $key, 'Insert Status' => 'Failed', 'Error Messages' => "* " . $results];
            }else{

                $formattedData[] = ['Row Id' => $key, 'Insert Status' => 'Success', 'Error Messages' => "-" ];
            }
        }

        return collect($formattedData);
    }

    public function headings(): array
    {
        return ["Row Id", "Insert Status", "Error Messages"];
    }
}
