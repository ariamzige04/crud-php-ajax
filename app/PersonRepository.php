<?php

declare(strict_types=1);

final class PersonRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * Referencia SQL de consulta general sin búsqueda.
     *
     * SELECT id, nombre, direccion, edad, email, telefono
     * FROM personas
     * ORDER BY id DESC
     * LIMIT :limit OFFSET :offset;
     *
     * Referencia SQL de consulta con búsqueda.
     *
     * SELECT id, nombre, direccion, edad, email, telefono
     * FROM personas
     * WHERE nombre LIKE :searchNombre
     *    OR direccion LIKE :searchDireccion
     *    OR email LIKE :searchEmail
     *    OR telefono LIKE :searchTelefono
     * ORDER BY id DESC
     * LIMIT :limit OFFSET :offset;
     */
    public function all(string $search = '', int $limit = 50, int $offset = 0): array
    {
        $limit = max(1, min($limit, 100));
        $offset = max(0, $offset);

        if ($search === '') {
            $stmt = $this->pdo->prepare(
                'SELECT id, nombre, direccion, edad, email, telefono
                 FROM personas
                 ORDER BY id DESC
                 LIMIT :limit OFFSET :offset'
            );
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchAll();
        }

        $searchTerm = '%' . $search . '%';
        $stmt = $this->pdo->prepare(
            'SELECT id, nombre, direccion, edad, email, telefono
             FROM personas
             WHERE nombre LIKE :searchNombre
                OR direccion LIKE :searchDireccion
                OR email LIKE :searchEmail
                OR telefono LIKE :searchTelefono
             ORDER BY id DESC
             LIMIT :limit OFFSET :offset'
        );

        $stmt->bindValue(':searchNombre', $searchTerm, PDO::PARAM_STR);
        $stmt->bindValue(':searchDireccion', $searchTerm, PDO::PARAM_STR);
        $stmt->bindValue(':searchEmail', $searchTerm, PDO::PARAM_STR);
        $stmt->bindValue(':searchTelefono', $searchTerm, PDO::PARAM_STR);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Referencia SQL para contar registros sin búsqueda.
     *
     * SELECT COUNT(*) FROM personas;
     *
     * Referencia SQL para contar registros con búsqueda.
     *
     * SELECT COUNT(*)
     * FROM personas
     * WHERE nombre LIKE :searchNombre
     *    OR direccion LIKE :searchDireccion
     *    OR email LIKE :searchEmail
     *    OR telefono LIKE :searchTelefono;
     */
    public function count(string $search = ''): int
    {
        if ($search === '') {
            $stmt = $this->pdo->query('SELECT COUNT(*) FROM personas');

            return (int)$stmt->fetchColumn();
        }

        $searchTerm = '%' . $search . '%';
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*)
             FROM personas
             WHERE nombre LIKE :searchNombre
                OR direccion LIKE :searchDireccion
                OR email LIKE :searchEmail
                OR telefono LIKE :searchTelefono'
        );

        $stmt->execute([
            'searchNombre' => $searchTerm,
            'searchDireccion' => $searchTerm,
            'searchEmail' => $searchTerm,
            'searchTelefono' => $searchTerm,
        ]);

        return (int)$stmt->fetchColumn();
    }

    /**
     * Referencia SQL de consulta por ID.
     *
     * SELECT id, nombre, direccion, edad, email, telefono
     * FROM personas
     * WHERE id = :id
     * LIMIT 1;
     */
    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, nombre, direccion, edad, email, telefono
             FROM personas
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $person = $stmt->fetch();

        return $person ?: null;
    }

    /**
     * Referencia SQL de inserción.
     *
     * INSERT INTO personas (nombre, direccion, edad, email, telefono)
     * VALUES (:nombre, :direccion, :edad, :email, :telefono);
     */
    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO personas (nombre, direccion, edad, email, telefono)
             VALUES (:nombre, :direccion, :edad, :email, :telefono)'
        );

        $stmt->execute([
            'nombre' => $data['nombre'],
            'direccion' => $data['direccion'],
            'edad' => $data['edad'],
            'email' => $data['email'] !== '' ? $data['email'] : null,
            'telefono' => $data['telefono'] !== '' ? $data['telefono'] : null,
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    /**
     * Referencia SQL de actualización.
     *
     * UPDATE personas
     * SET nombre = :nombre, direccion = :direccion, edad = :edad, email = :email, telefono = :telefono
     * WHERE id = :id;
     */
    public function update(int $id, array $data): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE personas
             SET nombre = :nombre,
                 direccion = :direccion,
                 edad = :edad,
                 email = :email,
                 telefono = :telefono
             WHERE id = :id'
        );

        $stmt->execute([
            'id' => $id,
            'nombre' => $data['nombre'],
            'direccion' => $data['direccion'],
            'edad' => $data['edad'],
            'email' => $data['email'] !== '' ? $data['email'] : null,
            'telefono' => $data['telefono'] !== '' ? $data['telefono'] : null,
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Referencia SQL de eliminación.
     *
     * DELETE FROM personas WHERE id = :id;
     */
    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM personas WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }
}
