<?php
declare(strict_types=1);

use DevinciIT\CerberusWeb\Config;

return [
    "hashes" => array_values(array_filter([getenv("GATEWAY_PASSWORD_HASH") ?: null])),
    "mode"   => Config::MODE_PROTECT_ALL,
    "except" => ["/assets/**", "/health"],
    "login_path"  => "/gateway",
    "logout_path" => "/gateway/logout",
    "redirect_after_login" => "/",
    "session_name" => "pwgw_session",
    "cookie_params" => ["httponly" => true, "samesite" => "Lax", "secure" => false, "path" => "/"],
    "title"   => "Demo — Restricted",
    "heading" => "Demo app is password protected",
    "message" => "Enter the access password to continue.",
];
