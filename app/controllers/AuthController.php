<?php
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../services/MailService.php';

class AuthController
{
    // ── Connexion ──────────────────────────────────────────────────
    public function index(): void
    {
        $error = '';
        require __DIR__ . '/../views/auth/login.php';
    }

    public function login(): void
    {
        $error        = '';
        $email        = trim($_POST['email']         ?? '');
        $password     = trim($_POST['password']      ?? '');
        $selectedRole = trim($_POST['selected_role'] ?? 'etudiant');

        // Vérification CAPTCHA
        $captchaAnswer   = (int)($_POST['captcha_answer']  ?? -1);
        $captchaExpected = (int)($_SESSION['captcha_result'] ?? -999);
        if ($captchaAnswer !== $captchaExpected) {
            $error = 'Réponse au CAPTCHA incorrecte. Veuillez réessayer.';
            require __DIR__ . '/../views/auth/login.php';
            return;
        }
        unset($_SESSION['captcha_result']);

        if ($email === '' || $password === '') {
            $error = 'Veuillez remplir tous les champs.';
            require __DIR__ . '/../views/auth/login.php';
            return;
        }

        $userModel = new User();
        $user      = $userModel->findByEmailAndPassword($email, $password);

        if (!$user) {
            $error = 'Identifiants incorrects.';
            require __DIR__ . '/../views/auth/login.php';
            return;
        }

        if ($user['role'] !== $selectedRole) {
            $error = 'Le rôle sélectionné ne correspond pas à ce compte.';
            require __DIR__ . '/../views/auth/login.php';
            return;
        }

        if (isset($user['email_confirmed']) && $user['email_confirmed'] == 0) {
            $error = 'Votre compte n\'est pas encore activé. Vérifiez votre email.';
            require __DIR__ . '/../views/auth/login.php';
            return;
        }

        $_SESSION['user'] = $user;
        header('Location: index.php?page=home');
        exit;
    }

    public function logout(): void
    {
        session_unset();
        session_destroy();
        header('Location: index.php?page=login');
        exit;
    }

    // ── Inscription ────────────────────────────────────────────────
    public function showRegister(): void
    {
        $error = $success = '';
        require __DIR__ . '/../views/auth/register.php';
    }

    public function register(): void
    {
        $error   = '';
        $success = '';
        $nom      = trim($_POST['nom']      ?? '');
        $prenom   = trim($_POST['prenom']   ?? '');
        $email    = trim($_POST['email']    ?? '');
        $password = trim($_POST['password'] ?? '');
        $confirm  = trim($_POST['confirm']  ?? '');

        if ($nom === '' || $prenom === '' || $email === '' || $password === '' || $confirm === '') {
            $error = 'Veuillez remplir tous les champs.';
            require __DIR__ . '/../views/auth/register.php';
            return;
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Adresse email invalide.';
            require __DIR__ . '/../views/auth/register.php';
            return;
        }
        if (strlen($password) < 4) {
            $error = 'Le mot de passe doit contenir au moins 4 caractères.';
            require __DIR__ . '/../views/auth/register.php';
            return;
        }
        if ($password !== $confirm) {
            $error = 'Les mots de passe ne correspondent pas.';
            require __DIR__ . '/../views/auth/register.php';
            return;
        }

        $userModel = new User();
        if ($userModel->findByEmail($email)) {
            $error = 'Cette adresse email est déjà utilisée.';
            require __DIR__ . '/../views/auth/register.php';
            return;
        }

        $token  = bin2hex(random_bytes(32));
        $userId = $userModel->create($nom, $prenom, $email, $password, $token);

        if (!$userId) {
            $error = 'Erreur lors de la création du compte. Veuillez réessayer.';
            require __DIR__ . '/../views/auth/register.php';
            return;
        }

        MailService::sendConfirmation($email, $prenom, $token);

        $success = "Compte créé ! Un email de confirmation a été envoyé à <strong>" . htmlspecialchars($email) . "</strong>.<br>
                    Cliquez sur le lien dans l'email pour activer votre compte.<br>
                    <small style='color:#888'>(Si vous ne le recevez pas, vérifiez vos spams ou consultez <code>logs/emails.log</code> en dev.)</small>";
        require __DIR__ . '/../views/auth/register.php';
    }

    // ── Confirmation email ─────────────────────────────────────────
    public function confirmEmail(): void
    {
        $token = trim($_GET['token'] ?? '');
        $error = $success = '';

        if ($token === '') {
            $error = 'Lien de confirmation invalide.';
        } else {
            $userModel = new User();
            $ok = $userModel->confirmAccount($token);
            if ($ok) {
                $success = 'Votre compte a bien été activé ! Vous pouvez maintenant vous connecter.';
            } else {
                $error = 'Lien invalide ou déjà utilisé.';
            }
        }
        require __DIR__ . '/../views/auth/confirm.php';
    }

    // ── Mot de passe oublié ────────────────────────────────────────
    public function showForgotPassword(): void
    {
        $error = $success = '';
        require __DIR__ . '/../views/auth/forgot_password.php';
    }

    public function forgotPassword(): void
    {
        $error   = '';
        $success = '';
        $email   = trim($_POST['email'] ?? '');

        $captchaAnswer   = (int)($_POST['captcha_answer']  ?? -1);
        $captchaExpected = (int)($_SESSION['captcha_result'] ?? -999);
        if ($captchaAnswer !== $captchaExpected) {
            $error = 'Réponse au CAPTCHA incorrecte. Veuillez réessayer.';
            require __DIR__ . '/../views/auth/forgot_password.php';
            return;
        }
        unset($_SESSION['captcha_result']);

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Adresse email invalide.';
            require __DIR__ . '/../views/auth/forgot_password.php';
            return;
        }

        $userModel = new User();
        $user = $userModel->findByEmail($email);
        if ($user) {
            $token = bin2hex(random_bytes(32));
            $userModel->storeResetToken($user['id'], $token);
            MailService::sendPasswordReset($email, $user['prenom'] ?? 'Étudiant', $token);
        }

        $success = "Si cette adresse est associée à un compte, un lien de réinitialisation vous a été envoyé.<br>
                    <small style='color:#888'>(Vérifiez vos spams ou consultez <code>logs/emails.log</code> en dev.)</small>";
        require __DIR__ . '/../views/auth/forgot_password.php';
    }

    // ── Réinitialisation mot de passe ──────────────────────────────
    public function showResetPassword(): void
    {
        $token   = trim($_GET['token'] ?? '');
        $error   = $success = '';
        $userModel = new User();
        $valid = $userModel->findByResetToken($token);
        if (!$valid) $error = 'Lien invalide ou expiré.';
        require __DIR__ . '/../views/auth/reset_password.php';
    }

    public function resetPassword(): void
    {
        $token    = trim($_POST['token']    ?? '');
        $password = trim($_POST['password'] ?? '');
        $confirm  = trim($_POST['confirm']  ?? '');
        $error    = $success = '';

        $userModel = new User();
        $user = $userModel->findByResetToken($token);

        if (!$user) {
            $error = 'Lien invalide ou expiré.';
            require __DIR__ . '/../views/auth/reset_password.php';
            return;
        }
        if (strlen($password) < 4) {
            $error = 'Le mot de passe doit contenir au moins 4 caractères.';
            require __DIR__ . '/../views/auth/reset_password.php';
            return;
        }
        if ($password !== $confirm) {
            $error = 'Les mots de passe ne correspondent pas.';
            require __DIR__ . '/../views/auth/reset_password.php';
            return;
        }

        $userModel->updatePassword($user['id'], $password);
        $userModel->clearResetToken($user['id']);
        $success = 'Mot de passe modifié avec succès !';
        require __DIR__ . '/../views/auth/reset_password.php';
    }

    // ── CAPTCHA AJAX ───────────────────────────────────────────────
    public function generateCaptcha(): void
    {
        $a = rand(1, 9);
        $b = rand(1, 9);
        $_SESSION['captcha_result'] = $a + $b;
        header('Content-Type: application/json');
        echo json_encode(['question' => "$a + $b"]);
        exit;
    }
}
