<?php

namespace Jensz12\HytaleCurseForge\Exceptions;

use Exception;
use Illuminate\Http\Client\RequestException;

/**
 * The node answered the download request with an error, for example because remote downloads are turned off in Wings.
 */
class NodeRefusedDownloadException extends Exception
{
    public static function from(RequestException $exception): self
    {
        $response = $exception->response;

        $reason = $response->json('error')
            ?? $response->json('errors.0.detail')
            ?? $response->json('message')
            ?? 'HTTP '.$response->status();

        return new self(trim((string) $reason), $response->status(), $exception);
    }
}
