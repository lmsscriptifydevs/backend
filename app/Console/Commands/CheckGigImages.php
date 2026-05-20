<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;

class CheckGigImages extends Command
{
    protected $signature = 'gig:check-images';
    protected $description = 'Strictly check if gig images are live';

    public function handle()
    {
        $this->info('Strict checking started...');
        $galleries = DB::table('giggalleries')->whereNotNull('image1')->get();

        foreach ($galleries as $item) {
            try {
                // GET request bhejenge taake pura response check kar saken
                $response = Http::timeout(7)->get($item->image1);

                // Do cheezon ka check:
                // 1. Status code 200 hona chahiye
                // 2. Response ki Header mein 'image' hona chahiye (taake redirects pakray jayen)
                $contentType = $response->header('Content-Type');
                $isImage = str_contains($contentType, 'image');

                if ($response->status() === 200 && $isImage) {
                    DB::table('giggalleries')->where('id', $item->id)->update(['is_live' => 1]);
                    $this->info("ID {$item->id}: Live");
                } else {
                    DB::table('giggalleries')->where('id', $item->id)->update(['is_live' => 0]);
                    $this->error("ID {$item->id}: Broken (Not an image or 404)");
                }
            } catch (\Exception $e) {
                DB::table('giggalleries')->where('id', $item->id)->update(['is_live' => 0]);
                $this->error("ID {$item->id}: Link unreachable");
            }
        }
        $this->info('Database Sync Done.');
    }
}