<?php
namespace App\Services;

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Http;
class EmailService
{
    public function sendEmail($code, $mail_to_address, $to_wm, $name)
    {
        $url = 'https://emailsend.canctests.com/';
    
        $response = Http::get($url, [
            'code' => $code,
            'email' => $mail_to_address,
            'name' => $name,
            'to_wm' => $to_wm,
        ]);
    
        // Check if the request was successful
        if ($response->successful()) {
            return 1; // Return whatever value you need upon success
        } else {
            // Handle the case where the request failed
            return 0;
        }
    }

    // Add more methods for other types of emails as needed
    public function sendOrderEmail($from_name,$to_email, $to_name)
    {
        $url = 'https://emailsend.canctests.com/emails.php';
    
        $response = Http::get($url, [
            'email' => $to_email,
            'name' => $to_name,
            'is_order' => 1,
            'from_name'=>$from_name
        ]);
    
        // Check if the request was successful
        if ($response->successful()) {
            return 1; // Return whatever value you need upon success
        } else {
            // Handle the case where the request failed
            return 0;
        }
    }
    public function sendJobInvitation($from_name,$to_email, $to_name)
    {
        $url = 'https://emailsend.canctests.com/emails.php';
    
        $response = Http::get($url, [
            'email' => $to_email,
            'name' => $to_name,
            'is_order' => 0,
            'from_name'=>$from_name
        ]);
    
        // Check if the request was successful
        if ($response->successful()) {
            return 1; // Return whatever value you need upon success
        } else {
            // Handle the case where the request failed
            return 0;
        }
    }
}

?>