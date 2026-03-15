<?php
/**
 * ComptaSaaS OHADA - Page d'Inscription
 */

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once SRC_PATH . '/Core/Auth.php';

use ComptaSaaS\Core\Auth;

$auth = Auth::getInstance();

// Rediriger si déjà connecté
if ($auth->check()) {
    header('Location: ' . BASE_URL . '/pages/dashboard/');
    exit;
}

$error = '';
$errors = [];

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Vérifier le CSRF
    if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Session expirée. Veuillez réessayer.';
    } else {
        // Validation
        $nom = trim($_POST['nom'] ?? '');
        $prenom = trim($_POST['prenom'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $entreprise = trim($_POST['entreprise'] ?? '');
        $telephone = trim($_POST['telephone'] ?? '');
        $pays = $_POST['pays'] ?? 'Cameroun';
        $password = $_POST['password'] ?? '';
        $passwordConfirm = $_POST['password_confirm'] ?? '';

        if (empty($nom)) $errors['nom'] = 'Le nom est requis';
        if (empty($email)) $errors['email'] = 'L\'email est requis';
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Email invalide';
        if (empty($entreprise)) $errors['entreprise'] = 'Le nom de l\'entreprise est requis';
        if (empty($password)) $errors['password'] = 'Le mot de passe est requis';
        elseif (strlen($password) < 8) $errors['password'] = 'Le mot de passe doit faire au moins 8 caractères';
        if ($password !== $passwordConfirm) $errors['password_confirm'] = 'Les mots de passe ne correspondent pas';

        if (empty($errors)) {
            $result = $auth->register([
                'nom' => $nom,
                'prenom' => $prenom,
                'email' => $email,
                'entreprise' => $entreprise,
                'telephone' => $telephone,
                'pays' => $pays,
                'password' => $password
            ]);

            if ($result['success']) {
                header('Location: login.php?registered=1');
                exit;
            } else {
                $error = $result['message'];
            }
        }
    }
}

$csrfToken = Auth::generateCsrfToken();

// Liste des pays OHADA
$paysOhada = [
    'Bénin', 'Burkina Faso', 'Cameroun', 'Centrafrique', 'Comores', 'Congo',
    'Côte d\'Ivoire', 'Gabon', 'Guinée', 'Guinée-Bissau', 'Guinée Équatoriale',
    'Mali', 'Niger', 'RD Congo', 'Sénégal', 'Tchad', 'Togo'
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Créer un compte - <?= APP_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        ohada: {
                            green: '#008751',
                            yellow: '#FCD116',
                            red: '#CE1126',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; }

        .gradient-ohada {
            background: linear-gradient(135deg, #008751 0%, #0369a1 100%);
        }
    </style>
</head>
<body class="min-h-screen bg-gray-50">
    <!-- Header -->
    <header class="gradient-ohada py-4">
        <div class="max-w-7xl mx-auto px-4 flex items-center justify-between">
            <a href="<?= BASE_URL ?>" class="flex items-center space-x-2 text-white">
                <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                </svg>
                <span class="text-xl font-bold">ComptaSaaS</span>
            </a>
            <a href="login.php" class="text-white/80 hover:text-white text-sm">
                Déjà un compte ? Se connecter
            </a>
        </div>
    </header>

    <main class="py-12">
        <div class="max-w-2xl mx-auto px-4">
            <!-- En-tête -->
            <div class="text-center mb-8">
                <h1 class="text-3xl font-bold text-gray-800 mb-2">Créez votre compte gratuit</h1>
                <p class="text-gray-600">14 jours d'essai gratuit, sans carte bancaire</p>
            </div>

            <!-- Formulaire -->
            <div class="bg-white rounded-2xl shadow-xl p-8">
                <?php if ($error): ?>
                <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-6">
                    <?= htmlspecialchars($error) ?>
                </div>
                <?php endif; ?>

                <form method="POST" class="space-y-6">
                    <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">

                    <!-- Informations personnelles -->
                    <div class="border-b pb-6">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">Informations personnelles</h3>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="nom" class="block text-sm font-medium text-gray-700 mb-1">
                                    Nom <span class="text-red-500">*</span>
                                </label>
                                <input type="text" id="nom" name="nom" required
                                       value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>"
                                       class="w-full px-4 py-3 border <?= isset($errors['nom']) ? 'border-red-500' : 'border-gray-300' ?> rounded-lg focus:ring-2 focus:ring-ohada-green focus:border-transparent"
                                       placeholder="Votre nom">
                                <?php if (isset($errors['nom'])): ?>
                                <p class="text-red-500 text-sm mt-1"><?= $errors['nom'] ?></p>
                                <?php endif; ?>
                            </div>

                            <div>
                                <label for="prenom" class="block text-sm font-medium text-gray-700 mb-1">
                                    Prénom
                                </label>
                                <input type="text" id="prenom" name="prenom"
                                       value="<?= htmlspecialchars($_POST['prenom'] ?? '') ?>"
                                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-ohada-green focus:border-transparent"
                                       placeholder="Votre prénom">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                            <div>
                                <label for="email" class="block text-sm font-medium text-gray-700 mb-1">
                                    Adresse email <span class="text-red-500">*</span>
                                </label>
                                <input type="email" id="email" name="email" required
                                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                                       class="w-full px-4 py-3 border <?= isset($errors['email']) ? 'border-red-500' : 'border-gray-300' ?> rounded-lg focus:ring-2 focus:ring-ohada-green focus:border-transparent"
                                       placeholder="vous@exemple.com">
                                <?php if (isset($errors['email'])): ?>
                                <p class="text-red-500 text-sm mt-1"><?= $errors['email'] ?></p>
                                <?php endif; ?>
                            </div>

                            <div>
                                <label for="telephone" class="block text-sm font-medium text-gray-700 mb-1">
                                    Téléphone
                                </label>
                                <input type="tel" id="telephone" name="telephone"
                                       value="<?= htmlspecialchars($_POST['telephone'] ?? '') ?>"
                                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-ohada-green focus:border-transparent"
                                       placeholder="+237 6XX XXX XXX">
                            </div>
                        </div>
                    </div>

                    <!-- Informations entreprise -->
                    <div class="border-b pb-6">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">Informations entreprise</h3>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="entreprise" class="block text-sm font-medium text-gray-700 mb-1">
                                    Nom de l'entreprise <span class="text-red-500">*</span>
                                </label>
                                <input type="text" id="entreprise" name="entreprise" required
                                       value="<?= htmlspecialchars($_POST['entreprise'] ?? '') ?>"
                                       class="w-full px-4 py-3 border <?= isset($errors['entreprise']) ? 'border-red-500' : 'border-gray-300' ?> rounded-lg focus:ring-2 focus:ring-ohada-green focus:border-transparent"
                                       placeholder="Raison sociale">
                                <?php if (isset($errors['entreprise'])): ?>
                                <p class="text-red-500 text-sm mt-1"><?= $errors['entreprise'] ?></p>
                                <?php endif; ?>
                            </div>

                            <div>
                                <label for="pays" class="block text-sm font-medium text-gray-700 mb-1">
                                    Pays <span class="text-red-500">*</span>
                                </label>
                                <select id="pays" name="pays" required
                                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-ohada-green focus:border-transparent">
                                    <?php foreach ($paysOhada as $p): ?>
                                    <option value="<?= $p ?>" <?= ($p === ($_POST['pays'] ?? 'Cameroun')) ? 'selected' : '' ?>>
                                        <?= $p ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Mot de passe -->
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">Sécurité</h3>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="password" class="block text-sm font-medium text-gray-700 mb-1">
                                    Mot de passe <span class="text-red-500">*</span>
                                </label>
                                <input type="password" id="password" name="password" required minlength="8"
                                       class="w-full px-4 py-3 border <?= isset($errors['password']) ? 'border-red-500' : 'border-gray-300' ?> rounded-lg focus:ring-2 focus:ring-ohada-green focus:border-transparent"
                                       placeholder="Minimum 8 caractères">
                                <?php if (isset($errors['password'])): ?>
                                <p class="text-red-500 text-sm mt-1"><?= $errors['password'] ?></p>
                                <?php endif; ?>
                            </div>

                            <div>
                                <label for="password_confirm" class="block text-sm font-medium text-gray-700 mb-1">
                                    Confirmer le mot de passe <span class="text-red-500">*</span>
                                </label>
                                <input type="password" id="password_confirm" name="password_confirm" required
                                       class="w-full px-4 py-3 border <?= isset($errors['password_confirm']) ? 'border-red-500' : 'border-gray-300' ?> rounded-lg focus:ring-2 focus:ring-ohada-green focus:border-transparent"
                                       placeholder="Répétez le mot de passe">
                                <?php if (isset($errors['password_confirm'])): ?>
                                <p class="text-red-500 text-sm mt-1"><?= $errors['password_confirm'] ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- CGU -->
                    <div class="flex items-start">
                        <input type="checkbox" id="cgu" name="cgu" required
                               class="mt-1 w-4 h-4 text-ohada-green border-gray-300 rounded">
                        <label for="cgu" class="ml-2 text-sm text-gray-600">
                            J'accepte les <a href="#" class="text-ohada-green hover:underline">conditions générales d'utilisation</a>
                            et la <a href="#" class="text-ohada-green hover:underline">politique de confidentialité</a>
                        </label>
                    </div>

                    <!-- Bouton -->
                    <button type="submit"
                            class="w-full py-3 px-4 bg-ohada-green hover:bg-green-700 text-white font-semibold rounded-lg transition duration-200 transform hover:scale-[1.02]">
                        Créer mon compte gratuit
                    </button>
                </form>
            </div>

            <!-- Avantages -->
            <div class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-white rounded-lg p-4 shadow text-center">
                    <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-3">
                        <svg class="w-6 h-6 text-ohada-green" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <h4 class="font-medium text-gray-800">14 jours gratuits</h4>
                    <p class="text-sm text-gray-500">Testez toutes les fonctionnalités</p>
                </div>

                <div class="bg-white rounded-lg p-4 shadow text-center">
                    <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-3">
                        <svg class="w-6 h-6 text-ohada-green" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                        </svg>
                    </div>
                    <h4 class="font-medium text-gray-800">Sans carte bancaire</h4>
                    <p class="text-sm text-gray-500">Aucun engagement</p>
                </div>

                <div class="bg-white rounded-lg p-4 shadow text-center">
                    <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-3">
                        <svg class="w-6 h-6 text-ohada-green" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z"/>
                        </svg>
                    </div>
                    <h4 class="font-medium text-gray-800">Support inclus</h4>
                    <p class="text-sm text-gray-500">Assistance par email</p>
                </div>
            </div>

            <p class="text-center text-sm text-gray-500 mt-8">
                &copy; <?= date('Y') ?> <?= APP_NAME ?> - Comptabilité SYSCOHADA Révisé
            </p>
        </div>
    </main>
</body>
</html>
