<?php

namespace Daworks\NcloudMailer;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Mail\Transport\Transport;
use Swift_Mime_SimpleMessage;
use Swift_Attachment;

class NcloudMailerDriver extends Transport
{
    protected const BASE_URI = 'https://mail.apigw.ntruss.com';
    protected const API_ENDPOINT = '/api/v1/mails';
    protected const FILE_API_ENDPOINT = '/api/v1/files';

    protected Client $client;
    protected string $authKey;
    protected string $serviceSecret;

    public function __construct(string $authKey, string $serviceSecret)
    {
        if (empty(trim($authKey)) || empty(trim($serviceSecret))) {
            throw new \InvalidArgumentException(
                'Ncloud Mailer credentials are required. Please check your config/services.php file.'
            );
        }

        $this->authKey = $authKey;
        $this->serviceSecret = $serviceSecret;
        $this->client = new Client(['base_uri' => self::BASE_URI]);

        parent::__construct();
    }

    public function send(Swift_Mime_SimpleMessage $message, &$failedRecipients = null): int
    {
        $this->beforeSendPerformed($message);

        try {
            $attachments = $this->uploadAttachments($message);

            $timestamp = $this->getTimestamp();
            $signature = $this->makeSignature($timestamp, 'POST', self::API_ENDPOINT);

            $response = $this->client->post(self::API_ENDPOINT, [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'x-ncp-apigw-timestamp' => $timestamp,
                    'x-ncp-iam-access-key' => $this->authKey,
                    'x-ncp-apigw-signature-v2' => $signature,
                    'x-ncp-lang' => 'ko_KR',
                ],
                'json' => $this->formatEmailData($message, $attachments),
            ]);

            if ($response->getStatusCode() !== 201) {
                throw new \Exception('Failed to send email: ' . $response->getBody());
            }

        } catch (GuzzleException $e) {
            throw new \Exception('Failed to send email via Ncloud: ' . $e->getMessage(), 0, $e);
        }

        $this->sendPerformed($message);

        return $this->numberOfRecipients($message);
    }

    protected function formatEmailData(Swift_Mime_SimpleMessage $message, array $attachments): array
    {
        $senderAddress = '';
        $senderName = '';
        if ($from = $message->getFrom()) {
            foreach ($from as $address => $name) {
                $senderAddress = $address;
                $senderName = $name;
                break;
            }
        }

        $recipients = [];
        if ($to = $message->getTo()) {
            foreach ($to as $address => $name) {
                $recipients[] = [
                    'address' => $address,
                    'name' => $name,
                    'type' => 'R',
                ];
            }
        }

        $data = [
            'senderAddress' => $senderAddress,
            'senderName' => $senderName,
            'title' => $message->getSubject(),
            'body' => $message->getBody(),
            'recipients' => $recipients,
            'individual' => true,
            'advertising' => false,
        ];

        if (!empty($attachments)) {
            $data['attachFileIds'] = $attachments;
        }

        return $data;
    }

    protected function uploadAttachments(Swift_Mime_SimpleMessage $message): array
    {
        $attachmentIds = [];

        foreach ($message->getChildren() as $child) {
            if ($child instanceof Swift_Attachment) {
                $timestamp = $this->getTimestamp();
                $signature = $this->makeSignature($timestamp, 'POST', self::FILE_API_ENDPOINT);

                $response = $this->client->post(self::FILE_API_ENDPOINT, [
                    'headers' => [
                        'x-ncp-apigw-timestamp' => $timestamp,
                        'x-ncp-iam-access-key' => $this->authKey,
                        'x-ncp-apigw-signature-v2' => $signature,
                    ],
                    'multipart' => [
                        [
                            'name' => 'fileList',
                            'contents' => $child->getBody(),
                            'filename' => $child->getFilename(),
                        ],
                    ],
                ]);

                $responseBody = json_decode($response->getBody()->getContents(), true);

                if (isset($responseBody['files'][0]['fileId'])) {
                    $attachmentIds[] = $responseBody['files'][0]['fileId'];
                }
            }
        }

        return $attachmentIds;
    }

    protected function makeSignature(int $timestamp, string $method, string $uri): string
    {
        $space = " ";
        $newLine = "\n";
        $hmac = $method . $space . $uri . $newLine . $timestamp . $newLine . $this->authKey;

        return base64_encode(hash_hmac('sha256', $hmac, $this->serviceSecret, true));
    }

    protected function getTimestamp(): int
    {
        return (int)round(microtime(true) * 1000);
    }
}
