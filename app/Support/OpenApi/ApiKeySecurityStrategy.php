<?php

namespace App\Support\OpenApi;

use Dedoc\Scramble\SecurityDocumentation\MiddlewareAuthSecurityStrategy;
use Dedoc\Scramble\Support\Generator\SecurityScheme;

class ApiKeySecurityStrategy extends MiddlewareAuthSecurityStrategy
{
    public function __construct()
    {
        parent::__construct(
            ['api.key', 'api.key:*'],
            SecurityScheme::http('bearer', 'API key')
                ->as('bearerAuth')
                ->setDescription('Azshrtr organization API key. Create one in the console under API keys.')
                ->default(),
        );
    }
}
