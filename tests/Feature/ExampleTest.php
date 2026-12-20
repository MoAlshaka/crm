<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_root_url_redirects_into_the_localized_app(): void
    {
        $this->get('/')->assertRedirect();
    }
}
