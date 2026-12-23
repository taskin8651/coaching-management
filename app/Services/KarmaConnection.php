<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class KarmaConnection
{
    public function endpoint(): ?string
    {
        $url = rtrim((string) config('karma.url'), '/');
        if (preg_match('~^http://(127\.0\.0\.1|localhost):([0-9]{1,5})$~D', $url, $m) && (int) $m[2] > 0 && (int) $m[2] <= 65535) {
            return $url;
        }

        return null;
    }

    public function status(): array
    {
        $url = $this->endpoint();
        $state = ['connection' => 'Not configured', 'tutor' => false, 'search' => false];
        if (! $url) {
            return $state;
        }
        try {
            $result = Http::withoutRedirecting()->connectTimeout(2)->timeout(7)->get($url.'/api/tags');
            if ($result->successful() && is_array($result->json('models'))) {
                $models = array_column($result->json('models'), 'name');

                return [
                    'connection' => 'Local connection',
                    'tutor' => in_array(config('karma.model'), $models, true),
                    'search' => in_array(config('karma.embedding'), $models, true),
                ];
            }
        } catch (\Exception $e) {
            // No endpoint, file names or certificate details are sent to the browser.
        }
        $state['connection'] = 'Unavailable';

        return $state;
    }
}
