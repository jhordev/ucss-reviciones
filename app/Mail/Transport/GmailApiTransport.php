<?php

namespace App\Mail\Transport;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;

/**
 * Sends the messages through the Gmail API of the account that authorized the system
 * (scope gmail.send), so no SMTP password is needed. The MIME message is built by
 * Symfony as usual and uploaded whole, attachments included.
 */
class GmailApiTransport extends AbstractTransport
{
    public const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    public const SEND_URL = 'https://gmail.googleapis.com/gmail/v1/users/me/messages/send';

    private ?string $accessToken = null;

    private int $expiresAt = 0;

    public function __construct(
        private string $refreshToken,
        private string $clientId,
        private string $clientSecret,
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        try {
            $response = Http::withToken($this->accessToken())
                ->timeout(60)
                ->post(self::SEND_URL, ['raw' => rtrim(strtr(base64_encode($message->toString()), '+/', '-_'), '=')]);
        } catch (ConnectionException $exception) {
            throw new TransportException('Connection could not be established with Gmail: '.$exception->getMessage(), 0, $exception);
        }

        if ($response->failed()) {
            throw new TransportException('Gmail API '.$response->status().': '.($response->json('error.message') ?? $response->body()));
        }
    }

    /**
     * Short-lived access token obtained from the refresh token, reused while valid.
     */
    private function accessToken(): string
    {
        if ($this->accessToken !== null && time() < $this->expiresAt) {
            return $this->accessToken;
        }

        try {
            $response = Http::asForm()->timeout(30)->post(self::TOKEN_URL, [
                'grant_type' => 'refresh_token',
                'refresh_token' => $this->refreshToken,
                'client_id' => $this->clientId,
                'client_secret' => $this->clientSecret,
            ]);
        } catch (ConnectionException $exception) {
            throw new TransportException('Connection could not be established with Google: '.$exception->getMessage(), 0, $exception);
        }

        if ($response->failed() || ! is_string($response->json('access_token'))) {
            throw new TransportException('Google OAuth '.$response->status().': '.($response->json('error') ?? $response->body()));
        }

        $this->accessToken = $response->json('access_token');
        $this->expiresAt = time() + (int) $response->json('expires_in', 3600) - 60;

        return $this->accessToken;
    }

    public function __toString(): string
    {
        return 'gmail+api://default';
    }
}
