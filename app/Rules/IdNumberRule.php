<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class IdNumberRule implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  \Closure(string): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if(!($this->isValidUserNumberID($value))){
            $fail('رقم الهوية غير صحيح ,قم بإدخال  رقم هوية صحيح');
        }
    }


    function isValidUserNumberID($ID) {


        // Remove this before deploy on production
      //  if($ID == "1111111111"  )
         //   return  true;

        $res = false;
        $sum_val = 0;
        $val = "";

        if (strlen($ID) < 10) {
            return false;
        } else {
            $m = 0;
            for ($i = 0; $i <= 9; $i++) {
                $m = $i + 1;

                if ($i % 2 == 0) {
                    $val = strval(intval(substr($ID, $i, $m - $i)) * 2);
                    $sum_val += intval(substr($val, 0, 1));
                    if (strlen($val) > 1) {
                        $sum_val += intval(substr($val, 1, 2));
                    }
                } else {
                    $sum_val += intval(substr($ID, $i, $m - $i));
                }
            }
        }

        if ($sum_val % 10 == 0) {
            $res = true;
        }

        return $res;
    }
}
