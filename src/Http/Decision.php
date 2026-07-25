<?php

declare(strict_types=1);

namespace DevinciIT\CerberusWeb\Http;

/**
 * The four outcomes the gateway can reach for a request.
 */
enum Decision
{
    /** Visitor is authenticated (or the path is exempt): let the app handle it. */
    case Allow;

    /** Show the login page (unauthenticated visitor on a protected path, or bad login). */
    case Challenge;

    /** Send a redirect (successful login, or logout). */
    case Redirect;

    /** Visitor is locked out by the throttle: show the login page with a lockout notice. */
    case Locked;
}
