<?php

namespace App\Enums;

/**
 * Class RatingType.
 *
 * @package namespace App\Enums;
 */
abstract class ReportType extends Enum
{
    const DD_PDF = "DD_PDF";
    const SA_PDF = "SA_PDF";
    const FULL_CSV = "FULL_CSV";
    const FINAL_CSV = "FINAL_CSV";
    const TRAINING_CSV = 'TRAINING_CSV';
    const EX_PDF = 'EX_PDF';

}