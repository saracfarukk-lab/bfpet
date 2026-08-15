<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Middleware\EnsureTrailingSlash;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class EnsureTrailingSlashTest extends TestCase
{
    protected bool $seed = false;

    public function test_it_redirects_get_requests_that_omit_the_trailing_slash(): void
    {
        $response = $this->runMiddleware('http://localhost/urun/sanayi-tipi-vantilator');

        $this->assertSame(301, $response->getStatusCode());
        $this->assertSame(
            '/urun/sanayi-tipi-vantilator/',
            parse_url((string) $response->headers->get('Location'), PHP_URL_PATH),
        );
    }

    public function test_it_keeps_an_existing_trailing_slash(): void
    {
        $response = $this->runMiddleware('http://localhost/urun/sanayi-tipi-vantilator/');

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('ok', $response->getContent());
    }

    public function test_admin_paths_are_not_forced_to_a_trailing_slash(): void
    {
        $response = $this->runMiddleware('http://localhost/yonetim/giris');

        $this->assertSame(200, $response->getStatusCode());
    }

    public function test_query_strings_are_preserved(): void
    {
        $response = $this->runMiddleware('http://localhost/ara?q=vantilator');

        $this->assertSame(301, $response->getStatusCode());

        $location = (string) $response->headers->get('Location');
        $this->assertSame('/ara/', parse_url($location, PHP_URL_PATH));
        $this->assertSame('q=vantilator', parse_url($location, PHP_URL_QUERY));
    }

    private function runMiddleware(string $url): Response
    {
        $request = Request::create($url, 'GET');

        return (new EnsureTrailingSlash)->handle(
            $request,
            static fn (): Response => new Response('ok'),
        );
    }
}
