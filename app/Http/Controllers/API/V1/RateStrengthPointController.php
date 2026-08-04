<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\RateStrengthPoint;
use Illuminate\Http\Request;

class RateStrengthPointController extends Controller
{
    public function update(Request $request, $id)
    {
        $rate = RateStrengthPoint::findOrFail($id);
        $rate->update($request->only('answer'));

        return response()->json($rate);
    }
}
