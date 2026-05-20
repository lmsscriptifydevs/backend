<?php
declare(strict_types=1);

namespace App\Services;
use Illuminate\Contracts\Mail\Mailer as MailerContract;
use Illuminate\Contracts\Notifications\Dispatcher as NotificationDispatcher;
use Illuminate\Contracts\Routing\UrlGenerator;
use Psr\Log\LoggerInterface;
use Illuminate\Mail\Mailable;
use Illuminate\Notifications\Notification;


/**
 * Service to notify sellers when files are uploaded for them.
 *
 * - Uses Mailer to send an email.
 * - Uses Notification Dispatcher to send framework notifications (database, push, broadcast).
 *
 * Usage:
 *   $service = app(\App\Services\SellerFileUploadNotification::class);
 *   $service->notify($seller, $files, $uploaderName);
 */
class SellerFileUploadNotification
{
    private MailerContract $mailer;
    private NotificationDispatcher $notifier;
    private UrlGenerator $url;
    private ?LoggerInterface $logger;

    public function __construct(
        MailerContract $mailer,
        NotificationDispatcher $notifier,
        UrlGenerator $url,
        LoggerInterface $logger = null
    ) {
        $this->mailer = $mailer;
        $this->notifier = $notifier;
        $this->url = $url;
        $this->logger = $logger;
    }

    /**
     * Notify a seller about uploaded files.
     *
     * $seller is expected to be a model that has:
     *  - email property (string)
     *  - notify($notification) method (uses Laravel's Notifiable trait)
     *
     * $files is an array of items with at least:
     *  - 'name' => string
     *  - optionally 'id' or 'path' to build download links
     *
     * $channels is an optional array of channels: ['mail', 'database', ...]
     */
    public function notify(object $seller, array $files, ?string $uploader = null, array $channels = ['mail', 'database']): bool
    {
        if (empty($files)) {
            return false;
        }

        try {
            $payload = $this->buildPayload($files, $uploader);

            if (in_array('mail', $channels, true) && $this->hasEmail($seller)) {
                $this->sendMail($seller->email, $payload);
            }

            if ($this->supportsNotifications($seller) && count(array_diff($channels, ['mail'])) > 0) {
                $notification = new SellerFilesUploadedNotification($payload);
                $this->notifier->send($seller, $notification);
            }

            return true;
        } catch (\Throwable $e) {
            if ($this->logger) {
                $this->logger->error('SellerFileUploadNotification error: ' . $e->getMessage(), [
                    'exception' => $e,
                    'seller' => $this->debugSeller($seller),
                ]);
            }
            return false;
        }
    }

    private function hasEmail(object $seller): bool
    {
        return isset($seller->email) && filter_var($seller->email, FILTER_VALIDATE_EMAIL);
    }

    private function supportsNotifications(object $seller): bool
    {
        return method_exists($seller, 'notify') || method_exists($seller, 'routeNotificationFor');
    }

    /**
     * Build payload with human friendly file list and links where possible.
     */
    private function buildPayload(array $files, ?string $uploader = null): array
    {
        $list = [];
        foreach ($files as $file) {
            $name = $file['name'] ?? ($file['filename'] ?? 'unknown');
            $link = $this->makeDownloadLink($file);
            $list[] = [
                'name' => $name,
                'link' => $link,
                'meta' => $file['meta'] ?? null,
            ];
        }

        return [
            'uploader' => $uploader,
            'uploaded_at' => now()->toDateTimeString(),
            'files' => $list,
            'summary' => count($list) . ' file' . (count($list) === 1 ? '' : 's') . ' uploaded',
        ];
    }

    /**
     * Attempt to build a download link for a file.
     * If route('files.download', ...) exists it will use it (signed link when possible),
     * otherwise it will return null.
     */
    private function makeDownloadLink(array $file): ?string
    {
        try {
            if (!empty($file['id'])) {
                // prefer signed route if available
                if (method_exists($this->url, 'signedRoute')) {
                    return $this->url->signedRoute('files.download', ['id' => $file['id']]);
                }
                return $this->url->route('files.download', ['id' => $file['id']]);
            }

            if (!empty($file['path'])) {
                // If the app exposes files via a named route that accepts a path, try that first
                if (method_exists($this->url, 'route') && $this->routeExists('files.serve')) {
                    return $this->url->route('files.serve', ['path' => $file['path']]);
                }

                // fallback to asset or storage URL
                if (function_exists('asset')) {
                    return asset($file['path']);
                }
            }
        } catch (\Throwable $e) {
            // swallow and return null
            if ($this->logger) {
                $this->logger->debug('Failed to build file link: ' . $e->getMessage(), ['file' => $file]);
            }
        }

        return null;
    }

    private function routeExists(string $name): bool
    {
        try {
            if (function_exists('app')) {
                $router = app('router');
                if ($router && method_exists($router, 'getRoutes')) {
                    return (bool) collect($router->getRoutes())->first(function ($r) use ($name) {
                        return $r->getName() === $name;
                    });
                }
            }
        } catch (\Throwable $e) {
            // ignore
        }
        return false;
    }

    private function sendMail(string $toEmail, array $payload): void
    {
        $mailable = new SellerFilesUploadedMailable($payload);
        $this->mailer->to($toEmail)->send($mailable);
    }

    private function debugSeller(object $seller): array
    {
        return [
            'id' => $seller->id ?? null,
            'email' => $seller->email ?? null,
        ];
    }
}

/**
 * Simple Mailable used by the service.
 */
class SellerFilesUploadedMailable extends Mailable
{
    private array $payload;

    public function __construct(array $payload)
    {
        parent::__construct();
        $this->payload = $payload;
        $this->subject($this->payload['summary'] ?? 'Files uploaded');
    }

    public function build()
    {
        // Build a simple plain text email. Adjust to use views if available.
        $lines = [];
        if (!empty($this->payload['uploader'])) {
            $lines[] = 'Uploader: ' . $this->payload['uploader'];
        }
        $lines[] = 'Time: ' . ($this->payload['uploaded_at'] ?? now()->toDateTimeString());
        $lines[] = '';
        $lines[] = 'Files:';
        foreach ($this->payload['files'] as $f) {
            $line = '- ' . ($f['name'] ?? 'unknown');
            if (!empty($f['link'])) {
                $line .= ' (' . $f['link'] . ')';
            }
            $lines[] = $line;
        }
        $body = implode("\n", $lines);

        return $this->text('emails.raw_plain')->with(['body' => $body])->viewable(function () use ($body) {
            // If no view 'emails.raw_plain' exists, we'll fallback to raw text
            return null;
        })->withSwiftMessage(function ($message) use ($body) {
            // Fallback: if no view used, set the body as plain text
            if ($message->getBody() === null) {
                $message->setBody($body, 'text/plain');
            }
        });
    }
}

/**
 * Lightweight Notification for other channels (database, broadcast, etc).
 */
class SellerFilesUploadedNotification extends Notification
{
    private array $payload;

    public function __construct(array $payload)
    {
        $this->payload = $payload;
    }

    public function via($notifiable)
    {
        // let the framework determine channels (e.g. ['database', 'broadcast'])
        return property_exists($notifiable, 'preferred_notification_channels')
            ? $notifiable->preferred_notification_channels
            : ['database'];
    }

    public function toArray($notifiable)
    {
        return $this->payload;
    }

    public function toDatabase($notifiable)
    {
        return $this->toArray($notifiable);
    }

    public function toBroadcast($notifiable)
    {
        return ['data' => $this->toArray($notifiable)];
    }

    public function toMail($notifiable)
    {
        // Provide a minimal representation if used via mail channel
        return (new \Illuminate\Notifications\Messages\MailMessage)
            ->subject($this->payload['summary'] ?? 'Files uploaded')
            ->line($this->payload['summary'] ?? 'Files were uploaded')
            ->line('Uploaded at: ' . ($this->payload['uploaded_at'] ?? now()->toDateTimeString()));
    }
}
