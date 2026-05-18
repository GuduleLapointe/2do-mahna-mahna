<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Process;

class LegacyAPIController extends Controller
{
    /**
     * Universal method to include and execute legacy PHP scripts
     *
     * @param string $path Path to the script relative to lib/opensim-helpers/
     * @param string $responseType Expected response type (text, html, xml, xmlrpc, json)
     * @return \Illuminate\Http\Response
     */
    public function include($path, $responseType = "text")
    {
        if (!file_exists($path)) {
            abort(404, "Legacy helper script not found: " . $path);
        }

        // Capture output buffer to get the script output
        ob_start();

        try {
            // Include the legacy script
            include $path;
            $output = ob_get_clean();

            // Format the output based on response type
            return $this->formatResponse($output, $responseType);
        } catch (\Exception $e) {
            ob_end_clean();
            abort(500, "Error executing legacy script: " . $e->getMessage());
        }
    }

    /**
     * Format response based on expected type
     *
     * @param mixed $content Content to format
     * @param string $type Response type
     * @return \Illuminate\Http\Response
     */
    protected function formatResponse($content, $type = "text")
    {
        switch (strtolower($type)) {
            case "json":
                if (is_array($content)) {
                    return response()->json($content);
                }
                return response($content, 200, [
                    "Content-Type" => "application/json",
                ]);

            case "xml":
            case "xmlrpc":
                return response($content, 200, ["Content-Type" => "text/xml"]);

            case "html":
                return response($content, 200, ["Content-Type" => "text/html"]);

            case "text":
            default:
                return response($content, 200, [
                    "Content-Type" => "text/plain",
                ]);
        }
    }
}
