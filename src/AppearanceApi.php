<?php

namespace Klxm\Quickbar;

use Override;
use Redaxo\Core\ApiFunction\ApiFunction;
use Redaxo\Core\ApiFunction\AsApiFunction;
use Redaxo\Core\ApiFunction\Result;
use Redaxo\Core\Core;
use Redaxo\Core\Http\Request;
use Redaxo\Core\Http\Response;

/** Look of the backend for the logged-in user (POST theme, scale) – response {theme, scale} */
#[AsApiFunction('quickbar_appearance')]
final class AppearanceApi extends ApiFunction
{
    #[Override]
    public function execute(): Result
    {
        $saved = Appearance::save(Core::requireUser(), Request::post('theme', 'string', 'default'), Request::post('scale', 'int', 100));

        Response::cleanOutputBuffers();
        Response::sendJson($saved);
        exit;
    }
}
