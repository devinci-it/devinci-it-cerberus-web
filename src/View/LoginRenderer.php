<?php

declare(strict_types=1);

namespace DevinciIT\CerberusWeb\View;

use DevinciIT\CerberusWeb\Config;

/**
 * Renders the login page to an HTML string. Isolates the include in its own
 * scope so the view template can only see the variables it is handed.
 */
final class LoginRenderer
{
    private string $viewFile;

    public function __construct(private readonly Config $config)
    {
        $this->viewFile = $config->viewPath ?? \dirname(__DIR__, 2) . '/resources/views/login.php';
    }

    public function render(
        string $action,
        string $fieldName,
        string $csrfToken,
        ?string $error = null,
        ?int $lockedUntil = null,
    ): string {
        $csrfField = sprintf(
            '<input type="hidden" name="_pwgw_csrf" value="%s">',
            htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8')
        );

        $data = [
            'title' => $this->config->title,
            'heading' => $this->config->heading,
            'message' => $this->config->message,
            'error' => $error,
            'csrfToken' => $csrfToken,
            'csrfField' => $csrfField,
            'action' => $action,
            'fieldName' => $fieldName,
            'lockedUntil' => $lockedUntil,
        ];

        return (static function (string $__file, array $__data): string {
            extract($__data, EXTR_SKIP);
            ob_start();
            include $__file;

            return (string) ob_get_clean();
        })($this->viewFile, $data);
    }
}
