<?php

namespace Klxm\Quickbar;

use rex;
use rex_api_function;
use rex_api_result;
use rex_request;
use rex_response;

use function mb_substr;

/**
 * Live search of the command palette (read-only): index.php?rex-api-call=quickbar&q=….
 *
 * The sources check the permissions of the logged-in user themselves ({@see Provider}).
 */
final class SearchApi extends rex_api_function
{
    public function execute(): rex_api_result
    {
        $user = self::user();
        $result = Quickbar::search(mb_substr(rex_request::get('q', 'string', ''), 0, 200), $user);

        self::json($result);
    }

    /** Logged-in user with permission for Quickbar – otherwise the request ends with 403 */
    public static function user(): \rex_user
    {
        $user = rex::getUser();
        if (!QuickbarAddon::allowed($user)) {
            rex_response::cleanOutputBuffers();
            rex_response::setStatus(rex_response::HTTP_FORBIDDEN);
            rex_response::sendJson(['error' => 'forbidden']);
            exit;
        }

        return $user;
    }

    /** Sends the JSON response and ends the request */
    public static function json(mixed $data): never
    {
        rex_response::cleanOutputBuffers();
        rex_response::setHeader('Cache-Control', 'no-store');
        rex_response::sendJson($data);
        exit;
    }
}
