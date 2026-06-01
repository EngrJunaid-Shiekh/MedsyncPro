<?php

namespace App\Services;

use App\Models\RetailSale;
use App\Models\Setting;
use Mike42\Escpos\PrintConnectors\WindowsPrintConnector;
use Mike42\Escpos\PrintConnectors\NetworkPrintConnector;
use Mike42\Escpos\PrintConnectors\FilePrintConnector;
use Mike42\Escpos\PrintConnectors\CupsPrintConnector;
use Mike42\Escpos\Printer;
use Mike42\Escpos\EscposImage;
use Illuminate\Support\Facades\Log;

class ThermalPrintService
{
    /**
     * Get the system default printer name.
     */
    public function getSystemDefaultPrinter()
    {
        $os = PHP_OS_FAMILY;
        try {
            if ($os === 'Windows') {
                $command = "wmic printer where default=true get name /format:value";
                $output = shell_exec($command);
                
                if ($output && str_contains($output, 'Name=')) {
                    // Result: Name=Printer Name
                    $printerName = trim(str_replace('Name=', '', $output));
                    Log::info("Detected Windows Default Printer (wmic): $printerName");
                    return $printerName ?: null;
                }
                
                return null;
            } else {
                // Linux/Ubuntu: parse lpstat -d
                $command = "lpstat -d";
                $output = shell_exec($command);
                if ($output && preg_match('/system default destination: (.*)/', $output, $matches)) {
                    Log::info("Detected Linux Default Printer: " . trim($matches[1]));
                    return trim($matches[1]);
                }
                return null;
            }
        } catch (\Exception $e) {
            Log::error("Failed to detect default printer: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Check if the printer is online and ready.
     */
    public function isPrinterOnline($printerName)
    {
        if (!$printerName) return false;

        $os = PHP_OS_FAMILY;
        Log::info("Checking printer connectivity for: $printerName (OS: $os)");
        
        try {
            if ($os === 'Windows') {
                // wmic is significantly faster than PowerShell for basic status checks (sub-200ms)
                $command = "wmic printer where \"name='$printerName'\" get workoffline,printerstatus /format:list";
                
                $output = shell_exec($command);
                Log::info("Connectivity check wmic output: " . ($output ?: 'NULL'));
                
                if (!$output || str_contains($output, 'No Instance(s) Available')) {
                    Log::warning("Printer '$printerName' not found via wmic.");
                    return false;
                }

                // Parse wmic list format (Key=Value)
                $lines = explode("\n", str_replace("\r", "", trim($output)));
                $data = [];
                foreach ($lines as $line) {
                    if (str_contains($line, '=')) {
                        list($key, $val) = explode('=', $line, 2);
                        $data[trim($key)] = trim($val);
                    }
                }

                $offline = strtoupper($data['WorkOffline'] ?? 'FALSE') === 'TRUE';
                $status = (int)($data['PrinterStatus'] ?? 0);

                // Windows PrinterStatus: 3 = Idle, 4 = Printing, 2 = Error, 1 = Paused
                // We mainly care about WorkOffline flag for physical connectivity
                if ($offline === true || ($status !== 0 && $status !== 3 && $status !== 4)) {
                    Log::warning("Printer '$printerName' is NOT ready. WorkOffline: " . ($offline ? 'YES' : 'NO') . ", Status: $status");
                    return false;
                }
                
                return true;
            } else {
                // Linux Logic
                $command = "lpstat -p \"$printerName\" 2>&1";
                $output = shell_exec($command);
                if (str_contains(strtolower($output), 'not found') || str_contains(strtolower($output), 'disabled') || str_contains(strtolower($output), 'offline')) {
                    return false;
                }
                return true;
            }
        } catch (\Exception $e) {
            Log::error("Connectivity check failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Print a retail sale receipt directly to a thermal printer.
     */
    public function printReceipt(RetailSale $sale, $printerName = null)
    {
        // Use provided name or detect it
        if (!$printerName) {
            $printerName = trim(Setting::get('default_printer'));
            if (!$printerName) {
                $printerName = $this->getSystemDefaultPrinter();
            }
        }

        if (!$printerName) {
            throw new \Exception("No thermal printer configured or detected on this system.");
        }
        
        // Connectivity Check (Always check to be safe, but now it's sub-200ms)
        if (!$this->isPrinterOnline($printerName)) {
            Log::error("Print aborted: Printer '$printerName' is offline or disconnected.");
            throw new \Exception("Printer is not connected or is offline. Please check your hardware.");
        }

        try {
            $os = PHP_OS_FAMILY;
            $connector = null;

            if ($os === 'Windows') {
                $connector = new WindowsPrintConnector($printerName);
            } else {
                // Linux/Ubuntu Logic
                if (filter_var($printerName, FILTER_VALIDATE_IP)) {
                    // If it's an IP address, use Network connector
                    $connector = new NetworkPrintConnector($printerName, 9100);
                } elseif (str_starts_with($printerName, '/dev/')) {
                    // If it's a device path (e.g. /dev/usb/lp0), use File connector
                    $connector = new FilePrintConnector($printerName);
                } else {
                    // Otherwise assume it's a printer name managed by CUPS
                    $connector = new CupsPrintConnector($printerName);
                }
            }

            if (!$connector) {
                throw new \Exception("Could not determine print connector for OS: $os and Printer: $printerName");
            }

            $printer = new Printer($connector);

            $printer->initialize();
            
            // Standard character width for 80mm printer with Font A (12x24)
            // 48 characters is the safe width for most 80mm printers
            $W = 48; 
            $pad = "  "; // Left padding to avoid touching the edge
            $contentW = $W - (strlen($pad) * 2); // Effective content width

            /* --- LOGO --- */
            $logoPath = Setting::get('pharmacy_logo');
            if ($logoPath) {
                // Check if GD extension is loaded
                if (!extension_loaded('gd')) {
                    Log::warning("Logo printing skipped: PHP GD extension is NOT enabled.");
                } else {
                    try {
                        // Increase memory limit for image processing if needed
                        ini_set('memory_limit', '256M');

                        // Build full path - check both with and without 'public/' prefix
                        $fullLogoPath = storage_path('app/public/' . $logoPath);
                        
                        // Also try without the 'public/' if the setting already includes it
                        if (!file_exists($fullLogoPath)) {
                            $fullLogoPath = storage_path('app/' . $logoPath);
                        }
                        
                        if (file_exists($fullLogoPath)) {
                            Log::info("Loading logo from: " . $fullLogoPath);
                            
                            // Load and print the logo using custom PHP 8 compatible class
                            // Reducing to 150x150 square and making it rounded (circular)
                            $img = PHP8GdEscposImage::loadFromFile($fullLogoPath, 150, 150, true);
                            $printer->setJustification(Printer::JUSTIFY_CENTER);
                            $printer->bitImage($img);
                            $printer->feed(1);
                        } else {
                            Log::warning("Logo file not found at: " . $fullLogoPath);
                            Log::info("Original logo path from settings: " . $logoPath);
                        }
                    } catch (\Exception $e) {
                        Log::error("Logo print failed: " . $e->getMessage());
                    }
                }
            } else {
                Log::info("No logo path configured in settings.");
            }

            /* --- HEADER --- */
            $printer->setJustification(Printer::JUSTIFY_CENTER);
            $printer->setEmphasis(true);
            
            // Use Double Width + Double Height for pharmacy name
            $printer->selectPrintMode(Printer::MODE_DOUBLE_WIDTH | Printer::MODE_DOUBLE_HEIGHT);
            $printer->text(strtoupper(Setting::get('pharmacy_name', 'MEDSYNC PRO')) . "\n");
            
            // Reset to normal size
            $printer->selectPrintMode(Printer::MODE_FONT_A);
            $printer->setEmphasis(false);
            
            $address = Setting::get('pharmacy_address', 'VILLAGE SOWKAI P/O RISALPUR TEH/DISTT MARDAN');
            $printer->text($this->wrapText(strtoupper($address), $W) . "\n");
            $printer->text(Setting::get('pharmacy_phone', '03172296768') . "\n");
            
            $printer->feed(1);
            
            /* --- DIVIDER --- */
            $printer->setJustification(Printer::JUSTIFY_LEFT);
            $printer->text($pad . str_repeat("=", $contentW) . "\n");

            /* --- SALE METADATA --- */
            $printer->setEmphasis(false);
            // Label width increased to 26 to shift values further right
            $printer->text(sprintf("%s%-24s: %s\n", $pad, "ORDER ID", $sale->invoice_number));
            $printer->text(sprintf("%s%-24s: %s\n", $pad, "DATE", $sale->created_at->format('d/m/Y g:i A')));
            
            $customerName = strtoupper(substr($sale->patient->name ?? 'WALK-IN', 0, 18));
            $printer->text(sprintf("%s%-24s: %s\n", $pad, "CUSTOMER", $customerName));
            
            $paymentMethod = strtoupper($sale->payment_method ?? 'CASH');
            $printer->text(sprintf("%s%-24s: %s\n", $pad, "PAYMENT", $paymentMethod));

            $pharmacist = strtoupper(substr($sale->user->name ?? 'ADMIN USER', 0, 18));
            $printer->text(sprintf("%s%-24s: %s\n", $pad, "PHARMACIST", $pharmacist));
            $printer->setEmphasis(false);
            
            $printer->text($pad . str_repeat("=", $contentW) . "\n");

            /* --- ITEMS TABLE --- */
            $printer->setEmphasis(true);
            // QTY(8) DESC(23) AMT(11) with spacing = 42 + pad(2) = 44
            $printer->text(sprintf("%s%-8s %-23s %11s\n", $pad, "UNIT/QTY", "DESCRIPTION", "AMOUNT"));
            $printer->setEmphasis(false);
            $printer->text($pad . str_repeat("-", $contentW) . "\n");
            
            foreach ($sale->items as $item) {
                $drugName = strtoupper($item->drug->name ?? 'UNKNOWN ITEM');
                $form = $item->drug->form ?? '';
                
                $printer->text($pad); // Left padding
                
                // Truncate name if too long
                $maxNameLen = $form ? 13 : 23;
                $displayDrugName = substr($drugName, 0, $maxNameLen);
                
                // Display Unit/Qty
                $qtyDisplay = $item->sale_unit_qty ? "{$item->sale_unit_qty} " . strtoupper(substr($item->sale_unit, 0, 3)) : $item->quantity;

                $printer->setEmphasis(true);
                $printer->text(sprintf("%-8s ", substr($qtyDisplay, 0, 8))); // QTY/UNIT Bold
                $printer->text($displayDrugName); // Name Bold
                $printer->setEmphasis(false);
                
                // Form in normal weight
                $formText = $form ? " (" . strtoupper($form) . ")" : "";
                $maxFormWidth = 23 - strlen($displayDrugName);
                $formDisplay = substr($formText, 0, $maxFormWidth);
                $printer->text($formDisplay);
                
                // Pad to reach Amount column
                $usedDescLen = strlen($displayDrugName) + strlen($formDisplay);
                $printer->text(str_repeat(" ", max(0, 23 - $usedDescLen)) . " ");
                
                $printer->setEmphasis(true);
                $printer->text(sprintf("%11s\n", number_format($item->subtotal, 2))); // Amount Bold
                $printer->setEmphasis(false);
            }
            
            $printer->text($pad . str_repeat("-", $contentW) . "\n");

            /* --- TOTALS --- */
            $printer->setJustification(Printer::JUSTIFY_RIGHT);
            
            $currencySymbol = Setting::get('currency_symbol', 'PKR');
            $subVal = $currencySymbol . " " . number_format($sale->subtotal, 2);
            $taxVal = $currencySymbol . " " . number_format($sale->tax, 2);
            $taxPercent = $sale->subtotal > 0 ? round(($sale->tax / $sale->subtotal) * 100) : 0;
            
            $printer->text("SUBTOTAL: $subVal" . $pad . "\n");
            $printer->text("TAX ($taxPercent%): $taxVal" . $pad . "\n");
            
            if ($sale->discount > 0) {
                $discountVal = $currencySymbol . " " . number_format($sale->discount, 2);
                $printer->text("DISCOUNT: - $discountVal" . $pad . "\n");
            }
            
            $printer->text($pad . str_repeat("-", $contentW) . "\n");
            
            // TOTAL Section - Bold (Removed double width/height as it was too big)
            $printer->setEmphasis(true);
            $totalAmount = $currencySymbol . " " . number_format($sale->total_amount, 2);
            $printer->text("TOTAL: $totalAmount" . $pad . "\n");
            $printer->setEmphasis(false);
            
            $printer->feed(1);
            $printer->text($pad . str_repeat("=", $contentW) . "\n");

            /* --- BARCODE --- */
            $printer->setJustification(Printer::JUSTIFY_CENTER);
            $printer->feed(1);
            
            try {
                $printer->setBarcodeHeight(60);
                $printer->setBarcodeWidth(2);
                $printer->setBarcodeTextPosition(Printer::BARCODE_TEXT_NONE); // Don't print text automatically
                $printer->barcode($sale->invoice_number, Printer::BARCODE_CODE39);
            } catch (\Exception $e) {
                Log::warning("Barcode print failed: " . $e->getMessage());
                // Print invoice number as text if barcode fails
                $printer->text($pad . $sale->invoice_number . "\n");
                $printer->feed(2);
            }

            /* --- FOOTER --- */
            $printer->setEmphasis(true);
            $footerText = strtoupper(Setting::get('invoice_footer', 'THANK YOU FOR CHOOSING MEDSYNC PRO!'));
            $printer->text($this->wrapText($footerText, $contentW) . "\n");
            $printer->setEmphasis(false);
            
            $printer->feed(1);
            $printer->cut();
            $printer->close();

            Log::info("Receipt printed successfully for invoice: " . $sale->invoice_number);
            return true;
            
        } catch (\Exception $e) {
            Log::error("Thermal Print Error: " . $e->getMessage());
            Log::error("Stack trace: " . $e->getTraceAsString());
            throw $e;
        }
    }

    /**
     * Wrap text to fit within specified width
     */
    private function wrapText($text, $width)
    {
        return wordwrap($text, $width, "\n", false);
    }
}