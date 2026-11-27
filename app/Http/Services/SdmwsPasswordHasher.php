<?php

namespace App\Http\Services;

use App\Exceptions\ServiceException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SdmwsPasswordHasher
{
    /**
     * Hash a plain password using the SDMWS encryption service.
     *
     * @throws ServiceException
     */
    public function hash(string $plain): string
    {
        try {
            $response = Http::acceptJson()
                ->asJson()
                ->connectTimeout(3)
                ->timeout(10)
                ->post(config('services.sdmws.encrypt_url'), [
                    'value' => $plain,
                ]);
        } catch (ConnectionException $exception) {
            Log::error('SDMWS password encryption request failed.', [
                'error' => $exception->getMessage(),
            ]);

            throw ServiceException::make(
                message: 'Layanan enkripsi password sedang tidak tersedia.',
                statusCode: 503,
            );
        }

        $code = $response->json('metadata.code');
        $hash = $response->json('metadata.data');

        if (! $response->successful() || (int) $code !== 200 || ! is_string($hash) || $hash === '') {
            Log::error('SDMWS password encryption returned an invalid response.', [
                'status' => $response->status(),
                'code' => $code,
            ]);

            throw ServiceException::make(
                message: 'Gagal memproses password.',
                statusCode: 503,
            );
        }

        return $hash;
    }

    /**
     * Compare a plain password with a hash from the SDMWS service.
     *
     * @throws ServiceException
     */
    public function check(string $plain, string $hash): bool
    {
        return hash_equals($hash, $this->hash($plain));
    }
}
