<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\Setting;

class WhatsAppService
{
    protected $token;
    protected $phoneId;
    protected $version;
    protected $baseUrl;

    public function __construct()
    {
        $this->token = Setting::get('whatsapp_api_token', env('WHATSAPP_API_TOKEN'));
        $this->phoneId = Setting::get('whatsapp_phone_id', env('WHATSAPP_PHONE_ID'));
        $this->version = Setting::get('whatsapp_version', env('WHATSAPP_VERSION', 'v19.0'));
        $this->baseUrl = "https://graph.facebook.com/{$this->version}/{$this->phoneId}";
    }

    /**
     * Send a PDF receipt to a customer's WhatsApp number.
     *
     * @param string $recipientPhone
     * @param string $pdfPath
     * @param string $filename
     * @return bool
     */
    public function sendReceipt(string $recipientPhone, string $pdfPath, string $filename = 'receipt.pdf'): bool
    {
        if (!$this->token || !$this->phoneId) {
            Log::warning('WhatsApp API credentials not configured.');
            return false;
        }

        // 1. Upload Media
        $mediaId = $this->uploadMedia($pdfPath);
        if (!$mediaId) {
            Log::error('Failed to upload PDF to WhatsApp media API.');
            return false;
        }

        // 2. Send Message with Media
        return $this->sendMessage($recipientPhone, $mediaId, $filename);
    }

    /**
     * Upload a file to WhatsApp Media API.
     */
    protected function uploadMedia(string $filePath): ?string
    {
        try {
            $response = Http::withToken($this->token)
                ->attach('file', file_get_contents($filePath), basename($filePath), ['Content-Type' => 'application/pdf'])
                ->post("https://graph.facebook.com/{$this->version}/{$this->phoneId}/media", [
                    'messaging_product' => 'whatsapp',
                ]);

            if ($response->successful()) {
                return $response->json('id');
            }

            Log::error('WhatsApp Media Upload Error', ['response' => $response->json()]);
            return null;
        } catch (\Exception $e) {
            Log::error('WhatsApp Media Upload Exception', ['message' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Send the WhatsApp message with the media ID.
     */
    protected function sendMessage(string $recipientPhone, string $mediaId, string $filename): bool
    {
        // Standardize phone number (remove +, spaces, leading zeros)
        $cleanPhone = preg_replace('/[^0-9]/', '', $recipientPhone);
        
        try {
            $response = Http::withToken($this->token)
                ->post("{$this->baseUrl}/messages", [
                    'messaging_product' => 'whatsapp',
                    'recipient_type' => 'individual',
                    'to' => $cleanPhone,
                    'type' => 'document',
                    'document' => [
                        'id' => $mediaId,
                        'filename' => $filename,
                    ],
                ]);

            if ($response->successful()) {
                Log::info("WhatsApp receipt sent to {$cleanPhone}");
                return true;
            }

            Log::error('WhatsApp Send Message Error', ['response' => $response->json()]);
            return false;
        } catch (\Exception $e) {
            Log::error('WhatsApp Send Message Exception', ['message' => $e->getMessage()]);
            return false;
        }
    }
}
