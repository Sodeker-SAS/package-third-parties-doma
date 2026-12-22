<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Infrastructure\Http\Support;

use Illuminate\Http\Request;
use LogicException;

/**
 * Módulo de una ruta de `ModuleThirdPartyController`: lo fija la app al montar la ruta con
 * `->defaults(...)`, nunca el navegador.
 *
 *  - `third_party_module`: código del módulo en el catálogo de permisos. Sus tipos tercero son
 *    los que Sódeker le asocia en Tipos Tercero (obligatorio).
 *  - `third_party_form`: código del formulario de extensión que guarda el módulo. Por defecto,
 *    el del módulo.
 *  - `third_party_permission`: módulo de permisos para «Editar» lo que ya tiene el tercero. Por
 *    defecto, el del módulo.
 *  - `third_party_views`: componentes Inertia de `create`, `edit` y `show` (obligatorio).
 */
final class ModuleThirdPartyRoute
{
    /** @param array<string, string> $views */
    public function __construct(
        public readonly string $module,
        public readonly string $form,
        public readonly string $permission,
        private readonly array $views,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $route = $request->route();
        $module = self::text($route?->parameter('third_party_module'));
        if ($module === null) {
            throw new LogicException('La ruta no declara el módulo: ->defaults(\'third_party_module\', \'<código>\').');
        }

        $views = $route?->parameter('third_party_views');

        return new self(
            module: $module,
            form: self::text($route?->parameter('third_party_form')) ?? $module,
            permission: self::text($route?->parameter('third_party_permission')) ?? $module,
            views: is_array($views) ? array_filter($views, 'is_string') : [],
        );
    }

    /** Componente Inertia de la acción (`create`, `edit` o `show`). */
    public function view(string $action): string
    {
        $view = $this->views[$action] ?? null;
        if ($view === null || trim($view) === '') {
            throw new LogicException("La ruta del módulo {$this->module} no declara la vista «{$action}» en third_party_views.");
        }

        return $view;
    }

    private static function text(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
