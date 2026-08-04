<?php

namespace App\Services;

use Exception;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class OracleBiPublisherService
{
    private Client $client;
    private string $baseUrl;
    private string $userId;
    private string $password;
    private int $timeout;
    private int $connectTimeout;
    private int $readTimeout;

    public function __construct()
    {
        $this->baseUrl = config('services.oracle_bi_publisher.url');
        $this->userId = config('services.oracle_bi_publisher.user_id');
        $this->password = config('services.oracle_bi_publisher.password');
        $this->timeout = (int) config('services.oracle_bi_publisher.timeout', 600);
        $this->connectTimeout = (int) config('services.oracle_bi_publisher.connect_timeout', 120);
        $this->readTimeout = (int) config('services.oracle_bi_publisher.read_timeout', 600);

        if (empty($this->baseUrl) || empty($this->userId) || empty($this->password)) {
            throw new RuntimeException('Oracle BI Publisher configuration is missing');
        }

        $this->client = new Client([
            'verify' => false, // Set to true in production with proper SSL certificates
            'timeout' => $this->timeout,
            'connect_timeout' => $this->connectTimeout,
            'read_timeout' => $this->readTimeout,
            'http_errors' => false, // Don't throw exceptions on HTTP error codes
            'curl' => [
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => false,
                CURLOPT_TIMEOUT => $this->timeout,
                CURLOPT_CONNECTTIMEOUT => $this->connectTimeout,
            ],
        ]);
    }

    /**
     * Generate a report from Oracle BI Publisher
     *
     * @param string $reportPath The absolute path to the report (e.g., '/ADAA/Maturity/Maturity_DeepDive/Maturity_DeepDive.xdo')
     * @param string $format The output format (pdf, xlsx, html, etc.)
     * @param array $parameters Array of parameters in format ['P_YER' => ['2025'], 'P_ENT' => ['GAMI']]
     * @return string The report content as a string
     * @throws Exception
     */
    public function generateReport(string $reportPath, string $format = 'pdf', array $parameters = []): string
    {
        try {
            $soapBody = $this->buildSoapRequest($reportPath, $format, $parameters);
            
            Log::info('Oracle BI Publisher Request', [
                'url' => $this->baseUrl,
                'report_path' => $reportPath,
                'format' => $format,
            ]);

            $response = $this->client->post($this->baseUrl, [
                'headers' => [
                    'Content-Type' => 'application/xml',
                    'SOAPAction' => '',
                ],
                'body' => $soapBody,
                'timeout' => $this->timeout,
                'connect_timeout' => $this->connectTimeout,
                'read_timeout' => $this->readTimeout,
                'curl' => [
                    CURLOPT_TIMEOUT => $this->timeout,
                    CURLOPT_CONNECTTIMEOUT => $this->connectTimeout,
                ],
            ]);

            $responseBody = $response->getBody()->getContents();
            
            // Check for SOAP faults
            if (strpos($responseBody, '<soapenv:Fault>') !== false) {
                $error = $this->extractSoapFault($responseBody);
                Log::error('Oracle BI Publisher SOAP Fault', ['error' => $error]);
                throw new RuntimeException('Oracle BI Publisher error: ' . $error);
            }

            // Extract the report content from SOAP response
            $reportContent = $this->extractReportContent($responseBody);
            
            if (empty($reportContent)) {
                Log::error('Oracle BI Publisher: Empty report content', ['response' => $responseBody]);
                throw new RuntimeException('Failed to extract report content from Oracle BI Publisher response');
            }

            Log::info('Oracle BI Publisher: Report generated successfully', [
                'report_path' => $reportPath,
                'format' => $format,
                'content_size' => strlen($reportContent),
            ]);

            return $reportContent;

        } catch (GuzzleException $e) {
            $errorCode = $e->getCode();
            $errorMessage = $e->getMessage();
            
            // Provide more helpful error messages for common timeout issues
            if (strpos($errorMessage, 'timed out') !== false || strpos($errorMessage, 'timeout') !== false) {
                $errorMessage = 'Connection to Oracle BI Publisher timed out. The server may be slow or unreachable. Please check network connectivity and server status.';
            } elseif (strpos($errorMessage, 'Connection refused') !== false) {
                $errorMessage = 'Connection to Oracle BI Publisher was refused. Please verify the server URL and that the service is running.';
            } elseif (strpos($errorMessage, 'SSL') !== false || strpos($errorMessage, 'certificate') !== false) {
                $errorMessage = 'SSL/TLS connection error with Oracle BI Publisher. Please verify SSL configuration.';
            }
            
            Log::error('Oracle BI Publisher HTTP Error', [
                'message' => $e->getMessage(),
                'code' => $errorCode,
                'report_path' => $reportPath,
                'url' => $this->baseUrl,
                'trace' => $e->getTraceAsString(),
            ]);
            
            throw new RuntimeException('Failed to connect to Oracle BI Publisher: ' . $errorMessage, $errorCode, $e);
        } catch (Exception $e) {
            Log::error('Oracle BI Publisher Error', [
                'message' => $e->getMessage(),
                'report_path' => $reportPath,
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

    /**
     * Generate a report and save it to storage
     *
     * @param string $reportPath The absolute path to the report
     * @param string $format The output format
     * @param array $parameters Report parameters
     * @param string $filename The filename to save (without extension)
     * @return string The saved file path
     * @throws Exception
     */
    public function generateAndSaveReport(
        string $reportPath,
        string $format = 'pdf',
        array $parameters = [],
        string $filename = null
    ): string {
        $reportContent = $this->generateReport($reportPath, $format, $parameters);

        if ($filename === null) {
            $filename = 'oracle_bi_report_' . time();
        }

        $extension = $format === 'xlsx' ? 'xlsx' : ($format === 'html' ? 'html' : 'pdf');
        $fullFilename = $filename . '.' . $extension;
        $storagePath = 'public/' . $fullFilename;

        \Illuminate\Support\Facades\Storage::put($storagePath, $reportContent);

        return $fullFilename;
    }

    /**
     * Build the SOAP request XML
     *
     * @param string $reportPath
     * @param string $format
     * @param array $parameters
     * @return string
     */
    private function buildSoapRequest(string $reportPath, string $format, array $parameters): string
    {
        $parameterXml = '';
        
        if (!empty($parameters)) {
            $parameterItems = '';
            foreach ($parameters as $name => $values) {
                if (!is_array($values)) {
                    $values = [$values];
                }
                
                $valueItems = '';
                foreach ($values as $value) {
                    $valueItems .= '<v2:item>' . htmlspecialchars($value, ENT_XML1) . '</v2:item>';
                }
                
                $parameterItems .= '<v2:item>
                     <v2:name>' . htmlspecialchars($name, ENT_XML1) . '</v2:name>
                     <v2:values>
                        ' . $valueItems . '
                     </v2:values>
                  </v2:item>';
            }
            
            $parameterXml = '<v2:parameterNameValues>
               <v2:listOfParamNameValues>
                  ' . $parameterItems . '
               </v2:listOfParamNameValues>
            </v2:parameterNameValues>';
        }

        return '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:v2="http://xmlns.oracle.com/oxp/service/v2">
   <soapenv:Header/>
   <soapenv:Body>
      <v2:runReport>
         <v2:reportRequest>
            <v2:reportAbsolutePath>' . htmlspecialchars($reportPath, ENT_XML1) . '</v2:reportAbsolutePath>
            <v2:attributeFormat>' . htmlspecialchars($format, ENT_XML1) . '</v2:attributeFormat>
            ' . $parameterXml . '
           <v2:sizeOfDataChunkDownload>-1</v2:sizeOfDataChunkDownload>
         </v2:reportRequest>
         <v2:userID>' . htmlspecialchars($this->userId, ENT_XML1) . '</v2:userID>
         <v2:password>' . htmlspecialchars($this->password, ENT_XML1) . '</v2:password>
      </v2:runReport>
   </soapenv:Body>
</soapenv:Envelope>';
    }

    /**
     * Extract report content from SOAP response
     *
     * @param string $soapResponse
     * @return string
     */
    private function extractReportContent(string $soapResponse): string
    {
        // Log the response for debugging (truncated if too long)
        $responsePreview = strlen($soapResponse) > 500 ? substr($soapResponse, 0, 500) . '...' : $soapResponse;
        Log::debug('Oracle BI Publisher Response Preview', ['preview' => $responsePreview]);

        // Method 1: Try with simple regex (handles whitespace and line breaks)
        // Use non-greedy match but with dotall flag for multiline content
        if (preg_match('/<reportBytes[^>]*>\s*(.*?)\s*<\/reportBytes>/s', $soapResponse, $matches)) {
            $content = trim($matches[1]);
            // Remove any whitespace, newlines, or carriage returns from base64 content
            $content = preg_replace('/\s+/', '', $content);
            if (!empty($content)) {
                $decoded = base64_decode($content, true);
                if ($decoded !== false && strlen($decoded) > 0) {
                    Log::info('Oracle BI Publisher: Successfully extracted report content via reportBytes tag', [
                        'decoded_size' => strlen($decoded)
                    ]);
                    return $decoded;
                }
            }
        }
        
        // Method 1b: Try with greedy match for very long content (more efficient for large files)
        if (preg_match('/<reportBytes[^>]*>\s*(.*)\s*<\/reportBytes>/s', $soapResponse, $matches)) {
            $content = trim($matches[1]);
            $content = preg_replace('/\s+/', '', $content);
            if (!empty($content)) {
                $decoded = base64_decode($content, true);
                if ($decoded !== false && strlen($decoded) > 0) {
                    Log::info('Oracle BI Publisher: Successfully extracted report content via reportBytes tag (greedy)');
                    return $decoded;
                }
            }
        }

        // Method 2: Try without namespace prefix
        if (preg_match('/<[^:]*reportBytes[^>]*>(.*?)<\/[^:]*reportBytes>/is', $soapResponse, $matches)) {
            $content = trim($matches[1]);
            if (!empty($content)) {
                $decoded = base64_decode($content, true);
                if ($decoded !== false) {
                    Log::info('Oracle BI Publisher: Successfully extracted report content via alternative pattern');
                    return $decoded;
                }
            }
        }

        // Method 3: Try using DOMDocument for more robust parsing
        try {
            libxml_use_internal_errors(true);
            $dom = new \DOMDocument();
            if (@$dom->loadXML($soapResponse)) {
                $xpath = new \DOMXPath($dom);
                $xpath->registerNamespace('soap', 'http://schemas.xmlsoap.org/soap/envelope/');
                $xpath->registerNamespace('v2', 'http://xmlns.oracle.com/oxp/service/v2');
                
                // Try various XPath queries
                $queries = [
                    '//reportBytes',
                    '//*[local-name()="reportBytes"]',
                    '//runReportReturn/reportBytes',
                    '//*[contains(local-name(), "report") and contains(local-name(), "Bytes")]',
                ];
                
                foreach ($queries as $query) {
                    $nodes = $xpath->query($query);
                    if ($nodes && $nodes->length > 0) {
                        $content = trim($nodes->item(0)->nodeValue);
                        if (!empty($content)) {
                            $decoded = base64_decode($content, true);
                            if ($decoded !== false) {
                                Log::info('Oracle BI Publisher: Successfully extracted report content via XPath', ['query' => $query]);
                                return $decoded;
                            }
                        }
                    }
                }
            }
            libxml_clear_errors();
        } catch (\Exception $e) {
            Log::warning('Oracle BI Publisher: DOM parsing failed', ['error' => $e->getMessage()]);
        }

        // Method 4: Try alternative response format
        if (preg_match('/<reportContent[^>]*>(.*?)<\/reportContent>/s', $soapResponse, $matches)) {
            $content = trim($matches[1]);
            if (!empty($content)) {
                $decoded = base64_decode($content, true);
                if ($decoded !== false) {
                    Log::info('Oracle BI Publisher: Successfully extracted report content via reportContent tag');
                    return $decoded;
                }
            }
        }

        // If no base64 content found, log the response structure for debugging
        Log::error('Oracle BI Publisher: Failed to extract report content', [
            'response_length' => strlen($soapResponse),
            'has_reportBytes' => strpos($soapResponse, 'reportBytes') !== false,
            'has_reportContent' => strpos($soapResponse, 'reportContent') !== false,
            'response_preview' => $responsePreview,
        ]);

        return '';
    }

    /**
     * Extract SOAP fault message
     *
     * @param string $soapResponse
     * @return string
     */
    private function extractSoapFault(string $soapResponse): string
    {
        if (preg_match('/<faultstring>(.*?)<\/faultstring>/s', $soapResponse, $matches)) {
            return $matches[1];
        }

        if (preg_match('/<soapenv:Text>(.*?)<\/soapenv:Text>/s', $soapResponse, $matches)) {
            return $matches[1];
        }

        return 'Unknown SOAP fault';
    }
}

