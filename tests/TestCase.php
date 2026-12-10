<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\Request;
use Illuminate\Testing\LoggedExceptionCollection;
use Symfony\Component\HttpFoundation\Response;

abstract class TestCase extends BaseTestCase
{
    /**
     * Halaman dirender React (Inertia); lihat PageResponse untuk cara assertSee membaca props halaman.
     *
     * @param  Response  $response
     * @param  Request  $request
     */
    protected function createTestResponse($response, $request): PageResponse
    {
        return tap(PageResponse::fromBaseResponse($response, $request), function (PageResponse $response) {
            $response->withExceptions(
                $this->app->bound(LoggedExceptionCollection::class)
                    ? $this->app->make(LoggedExceptionCollection::class)
                    : new LoggedExceptionCollection
            );
        });
    }
}
