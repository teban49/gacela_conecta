<?php

namespace App\Core;

/**
 * Reglas de acceso por rol para la intranet y documentos de Calidad.
 */
class RoleAccess
{
    /** Roles que consultan las empresas de todo el grupo. */
    private const ALL_COMPANIES_ROLES = ['admin', 'directivos'];

    /** Roles que ven todas las áreas de Calidad. */
    private const ALL_AREAS_ROLES = ['admin', 'gerencia', 'directivos'];

    /** Áreas de Calidad visibles por rol; gestion-humana la ven todos. */
    private const AREAS_BY_ROLE = [
        'operaciones' => ['mantenimiento', 'torre-control'],
        'vinculaciones' => ['vinculaciones'],
        'juridica' => [],
        'tesoreria' => ['compras-proveedores'],
        'contabilidad' => [],
        'rrhh' => ['calidad'],
        'usuario' => ['servicio-cliente'],
        'usuario_pruebas' => ['servicio-cliente'],
    ];

    private const QUALITY_AREA_ALIASES = [
        'vinculaciones' => ['vinculacion'],
        'mantenimiento' => [],
        'torre-control' => ['torre control', 'torre de control'],
        'calidad' => [],
        'tecnologia' => ['sistemas', 'informatica'],
        'gerencia' => [],
        'servicio-cliente' => ['servicio cliente', 'servicio al cliente', 'atencion al cliente'],
        'gestion-humana' => ['gestion humana', 'recursos humanos', 'rrhh'],
        'compras-proveedores' => ['compras', 'compras y proveedores', 'proveedores', 'tesoreria'],
    ];

    public static function roleCodes(?array $user): array
    {
        return array_values(array_filter(array_map(
            static fn ($role) => is_array($role) ? ($role['Codigo'] ?? '') : $role,
            $user['roles'] ?? []
        )));
    }

    public static function isAdmin(?array $user): bool
    {
        return in_array('admin', self::roleCodes($user), true);
    }

    public static function seesAllCompanies(?array $user): bool
    {
        return (bool) array_intersect(self::ALL_COMPANIES_ROLES, self::roleCodes($user));
    }

    /** @return string[]|null null = todas las áreas */
    public static function calidadAreas(?array $user): ?array
    {
        $roles = self::roleCodes($user);
        if (array_intersect(self::ALL_AREAS_ROLES, $roles)) {
            return null;
        }

        $areas = ['gestion-humana'];
        foreach ($roles as $role) {
            $areas = array_merge($areas, self::AREAS_BY_ROLE[$role] ?? []);
        }
        $areas = array_merge($areas, self::managerCalidadAreas($user));
        return array_values(array_unique($areas));
    }

    public static function canViewCalidadArea(?array $user, string $area): bool
    {
        $areas = self::calidadAreas($user);
        return $areas === null || in_array($area, $areas, true);
    }

    public static function canManageCalidadArea(?array $user, string $area): bool
    {
        if (self::isAdmin($user)) {
            return true;
        }

        return in_array($area, self::managerCalidadAreas($user), true);
    }

    private static function managerCalidadAreas(?array $user): array
    {
        $cargoName = (string) ($user['CargoNombre'] ?? '');
        if (stripos($cargoName, 'jefe') === false) {
            return [];
        }

        $profileArea = self::normalizeArea((string) ($user['Area'] ?? ''));
        $areas = self::qualityAreaIdsForValue($profileArea);
        if ($areas) {
            return $areas;
        }

        $areas = self::qualityAreaIdsForValue(self::normalizeArea($cargoName));
        if ($areas) {
            return $areas;
        }
        if ($profileArea !== '') {
            return [];
        }

        foreach (self::roleCodes($user) as $role) {
            $areas = array_merge($areas, self::AREAS_BY_ROLE[$role] ?? []);
        }

        return array_values(array_unique($areas));
    }

    private static function qualityAreaIdsForValue(string $value): array
    {
        if ($value === '') {
            return [];
        }

        $areas = [];
        foreach (self::QUALITY_AREA_ALIASES as $areaId => $aliases) {
            foreach (array_merge([$areaId], $aliases) as $alias) {
                if (str_contains($value, self::normalizeArea($alias))) {
                    $areas[] = $areaId;
                    break;
                }
            }
        }
        if (str_contains($value, 'operaciones')) {
            $areas = array_merge($areas, ['mantenimiento', 'torre-control']);
        }
        if (str_contains($value, 'rrhh') || str_contains($value, 'recursos humanos')) {
            $areas[] = 'calidad';
        }

        return array_values(array_unique($areas));
    }

    private static function normalizeArea(string $value): string
    {
        $value = strtolower(trim($value));
        return strtr($value, [
            'á' => 'a',
            'é' => 'e',
            'í' => 'i',
            'ó' => 'o',
            'ú' => 'u',
            'ü' => 'u',
            'ñ' => 'n',
        ]);
    }
}
