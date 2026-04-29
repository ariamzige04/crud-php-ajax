<?php

declare(strict_types=1);

final class Validator
{
    /**
     * Valida y normaliza los datos básicos de una persona.
     *
     * @return array{valid: bool, errors: array<string, string>, data: array<string, mixed>}
     */
    public static function person(array $input): array
    {
        $data = [
            'nombre' => self::cleanText((string)($input['nombre'] ?? '')),
            'direccion' => self::cleanText((string)($input['direccion'] ?? '')),
            'edad' => filter_var($input['edad'] ?? null, FILTER_VALIDATE_INT),
            'email' => mb_strtolower(trim((string)($input['email'] ?? ''))),
            'telefono' => self::cleanText((string)($input['telefono'] ?? '')),
        ];

        $errors = [];

        if ($data['nombre'] === '' || mb_strlen($data['nombre']) < 2 || mb_strlen($data['nombre']) > 120) {
            $errors['nombre'] = 'El nombre debe tener entre 2 y 120 caracteres.';
        }

        if ($data['direccion'] === '' || mb_strlen($data['direccion']) < 5 || mb_strlen($data['direccion']) > 180) {
            $errors['direccion'] = 'La dirección debe tener entre 5 y 180 caracteres.';
        }

        if ($data['edad'] === false || $data['edad'] < 1 || $data['edad'] > 120) {
            $errors['edad'] = 'La edad debe ser un número entre 1 y 120.';
        }

        if ($data['email'] !== '' && (mb_strlen($data['email']) > 120 || !filter_var($data['email'], FILTER_VALIDATE_EMAIL))) {
            $errors['email'] = 'El correo electrónico no tiene un formato válido.';
        }

        if ($data['telefono'] !== '' && !preg_match('/^[0-9+()\-\s]{7,20}$/', $data['telefono'])) {
            $errors['telefono'] = 'El teléfono solo puede contener números, espacios, +, -, y paréntesis.';
        }

        return [
            'valid' => $errors === [],
            'errors' => $errors,
            'data' => $data,
        ];
    }

    public static function positiveId(mixed $value): ?int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT);

        return ($id !== false && $id > 0) ? $id : null;
    }

    public static function page(mixed $value, int $default = 1): int
    {
        $page = filter_var($value, FILTER_VALIDATE_INT);

        if ($page === false || $page < 1) {
            return $default;
        }

        return $page;
    }

    public static function perPage(mixed $value, int $default = 10): int
    {
        $perPage = filter_var($value, FILTER_VALIDATE_INT);

        if ($perPage === false) {
            return $default;
        }

        return max(5, min($perPage, 50));
    }

    public static function limit(mixed $value, int $default = 50): int
    {
        $limit = filter_var($value, FILTER_VALIDATE_INT);

        if ($limit === false) {
            return $default;
        }

        return max(1, min($limit, 100));
    }

    public static function offset(mixed $value): int
    {
        $offset = filter_var($value, FILTER_VALIDATE_INT);

        return ($offset !== false && $offset >= 0) ? $offset : 0;
    }

    public static function search(mixed $value): string
    {
        return mb_substr(self::cleanText((string)($value ?? '')), 0, 80);
    }

    private static function cleanText(string $value): string
    {
        $value = trim($value);
        $value = preg_replace('/\s+/u', ' ', $value) ?? '';

        return $value;
    }
}
