<?php

namespace Klxm\Quickbar;

use Override;
use Redaxo\Core\ApiFunction\ApiFunction;
use Redaxo\Core\ApiFunction\AsApiFunction;
use Redaxo\Core\ApiFunction\Result;
use Redaxo\Core\Core;
use Redaxo\Core\Http\Request;
use Redaxo\Core\Http\Response;

/** One setting of the logged-in user (POST setting, value) – response {ok} */
#[AsApiFunction('quickbar_user_settings')]
final class UserSettingsApi extends ApiFunction
{
    #[Override]
    public function execute(): Result
    {
        $ok = UserSettings::save(Core::requireUser(), Request::post('setting', 'string', ''), Request::post('value', 'string', ''));

        Response::cleanOutputBuffers();
        if (!$ok) {
            Response::setStatus(Response::HTTP_BAD_REQUEST);
        }
        Response::sendJson(['ok' => $ok]);
        exit;
    }
}
