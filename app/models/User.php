<?php
require_once __DIR__ . '/../../config/database.php';

class User {
    private PDO $pdo;

    public function __construct() {
        $db = new Database();
        $this->pdo = $db->getConnection();
    }

    public function findByEmailAndPassword(string $email, string $password): array|false {
        $stmt = $this->pdo->prepare(
            'SELECT id, email, role, boursier, izly_balance, nom, prenom, email_confirmed
             FROM users WHERE email=:email AND password=:password LIMIT 1'
        );
        $stmt->execute([':email'=>$email,':password'=>$password]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function findByEmail(string $email): array|false {
        $stmt = $this->pdo->prepare(
            'SELECT id, email, nom, prenom, role, email_confirmed FROM users WHERE email=:email LIMIT 1'
        );
        $stmt->execute([':email'=>$email]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function create(string $nom, string $prenom, string $email, string $password, string $token): int|false {
        $stmt = $this->pdo->prepare(
            'INSERT INTO users (nom, prenom, email, password, role, boursier, izly_balance, email_token, email_confirmed)
             VALUES (:nom, :prenom, :email, :password, "etudiant", 0, 30.00, :token, 0)'
        );
        $ok = $stmt->execute([
            ':nom'      => $nom,
            ':prenom'   => $prenom,
            ':email'    => $email,
            ':password' => $password,
            ':token'    => $token,
        ]);
        return $ok ? (int)$this->pdo->lastInsertId() : false;
    }

    public function confirmAccount(string $token): bool {
        $stmt = $this->pdo->prepare(
            'UPDATE users SET email_confirmed=1, email_token=NULL WHERE email_token=:token AND email_confirmed=0'
        );
        $stmt->execute([':token' => $token]);
        return $stmt->rowCount() > 0;
    }

    public function storeResetToken(int $userId, string $token): void {
        $expires = date('Y-m-d H:i:s', time() + 3600); // 1h
        $this->pdo->prepare(
            'UPDATE users SET reset_token=:token, reset_expires=:expires WHERE id=:id'
        )->execute([':token'=>$token, ':expires'=>$expires, ':id'=>$userId]);
    }

    public function findByResetToken(string $token): array|false {
        $stmt = $this->pdo->prepare(
            'SELECT id, email, prenom FROM users
             WHERE reset_token=:token AND reset_expires > NOW() LIMIT 1'
        );
        $stmt->execute([':token'=>$token]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function updatePassword(int $userId, string $password): void {
        $this->pdo->prepare('UPDATE users SET password=:pw WHERE id=:id')
                  ->execute([':pw'=>$password, ':id'=>$userId]);
    }

    public function clearResetToken(int $userId): void {
        $this->pdo->prepare('UPDATE users SET reset_token=NULL, reset_expires=NULL WHERE id=:id')
                  ->execute([':id'=>$userId]);
    }

    public function getIzlyBalance(int $userId): float {
        $stmt = $this->pdo->prepare('SELECT izly_balance FROM users WHERE id=:id');
        $stmt->execute([':id'=>$userId]);
        $r = $stmt->fetch(PDO::FETCH_ASSOC);
        return $r ? (float)$r['izly_balance'] : 0.0;
    }

    public function updateIzlyBalance(int $userId, float $newAmount): bool {
        return $this->pdo->prepare('UPDATE users SET izly_balance=:amount WHERE id=:id')
                         ->execute([':amount'=>$newAmount,':id'=>$userId]);
    }

    public function getById(int $id): array|false {
        $stmt = $this->pdo->prepare(
            'SELECT id, nom, prenom, email, role, boursier, izly_balance FROM users WHERE id=:id'
        );
        $stmt->execute([':id'=>$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function updateProfil(int $id, string $nom, string $prenom, string $email): bool {
        return $this->pdo->prepare(
            'UPDATE users SET nom=:nom, prenom=:prenom, email=:email WHERE id=:id'
        )->execute([':nom'=>$nom,':prenom'=>$prenom,':email'=>$email,':id'=>$id]);
    }
}
