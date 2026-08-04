<?php

namespace App\Jobs;

use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\Request;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;

class BulkEntityInsertJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $filePath;
    protected $currentUser;
    protected $token;



    /**
     * Create a new job instance.
     */
    public function __construct($filePath,$currentUser,$token)
    {
        $this->filePath = $filePath;
        $this->currentUser = $currentUser;
        $this->token = $token;

    }

    /**
     * Execute the job.
     * @throws \Exception
     */
    public function handle(): void
    {

        $data = $this->readExcelFile(storage_path('app/' . $this->filePath));
        \Illuminate\Support\Facades\Log::info('File in  processing ', ['data' => $data]);

        $resultData = [];
        if (count($data) > 1) {
            foreach ($data as $key => $row) {
                // Skip the first row
                if ($key == 0) {
                    continue;
                }

                $requestData = [
                    'name:en' => ($row[2] != '') ? $row[2] : $row[1],
                    'name:ar' => $row[1],
                    'address:en' => 'KSA',
                    'address:ar' => 'المملكة العربية السعودية', //$row[4],
                    'shortname:en' => $row[1], //$row[7],
                    'shortname:ar' => $row[1], //$row[6],
                    'code' => $row[0],
                    'include_beneficiary_experience' => false,
                    'employees_number' => 100, //$row[3],
                    'first_name' => ($row[8] != '') ? $row[8] : 'first_name' . time(),
                    'last_name' => ($row[9] != '') ? $row[9] : 'last_name' . time(),
                    'email' => $row[10],
                    'id_number' => $row[11],
                    'onboarding_date' =>  Carbon::today()
                ];

                $headers = [
                    'HTTP_Authorization' => $this->token,
                    'HTTP_Accept'        => 'application/json',
                ];


                \Illuminate\Support\Facades\Log::info('data to store ', ['data' => $requestData]);

                $request = Request::create(
                    '/api/v1/entities',
                    'POST',
                    $requestData,
                    [],
                    [],
                    $headers
                );
                
                try {
                    $response = app()->handle($request);
                    \Illuminate\Support\Facades\Log::info($response->getContent());
                   /*  in case sync mode
                   if ($response instanceof \Illuminate\Http\RedirectResponse) {
                        $errors = session('errors');
                        if ($errors) {
                            $resultData[$key] = $errors->all();
                            error_log("Fail : ".implode(' - ', $errors->all()));
                        }*/
                        $ff = $response->getStatusCode();
                    if ($response->getStatusCode() != 200) {
                        $responseToArray = json_decode($response->getContent(), true);
                        if (key_exists('errors', $responseToArray)) {
                            $errorsData = [];
                            foreach ($responseToArray['errors'] as  $values) {
                                foreach ($values as  $value) {
                                    $errorsData[] = $value;
                                }
                            }
                            $resultData[$key] = $errorsData;
                            error_log("Fail : ".implode(' - ', $errorsData));
                        }
                    } else {
                        $resultData[$key]  = [];
                        error_log("Success : ".$response->getContent() );
                    }
                } catch (\Exception $e) {
                }


            }

            $timestamp = Carbon::now()->format('Ymd_His');
            $fileName = 'bulk_insert_errors_report_' . $timestamp . '.xlsx';
            $filePath = storage_path('app/public/' . $fileName);

            // Create and store the Excel file
            Excel::store(new ErrorsExport($resultData), 'public/'.$fileName);

            Log::info($resultData);

            // Send email with attachment
            Mail::raw('Please find the attached bulk insert entities report.', function($message) use ($filePath) {
                $message->to($this->currentUser->email, $this->currentUser->name)
                    ->subject('Bulk Insert Entities Report')
                    ->attach($filePath);
            });
        }


    }


    private function readExcelFile($filePath): array
    {
        $spreadsheet = IOFactory::load($filePath);
        $sheet = $spreadsheet->getActiveSheet();
        return $sheet->toArray();
    }
}
