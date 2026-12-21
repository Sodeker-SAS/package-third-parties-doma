<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Employees\Infrastructure\Http\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Sodeker\ThirdParties\Employees\Domain\Exceptions\InvalidEmployeeExtensionException;

/**
 * Respuesta de una extensión Empleado que no se pudo guardar (faltan obligatorios o
 * una entidad no es de su tipo): 422 con el mensaje junto a cada campo
 * (`extensions.employees.<campo>`), igual en todas las apps. La registra el provider
 * del módulo en el manejador de excepciones de la app.
 */
final class RenderInvalidEmployeeExtension
{
    public function __invoke(InvalidEmployeeExtensionException $e, Request $request): JsonResponse|RedirectResponse
    {
        $errors = [];
        foreach ($e->fieldMessages() as $field => $message) {
            $errors['extensions.employees.'.$field] = [$message];
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'errors' => $errors ?: ['extensions.employees' => [$e->getMessage()]],
                'error_code' => 'EMPLOYEE_EXTENSION_INVALID',
            ], 422);
        }

        return back()->withErrors(['extensions' => $e->getMessage()]);
    }
}
