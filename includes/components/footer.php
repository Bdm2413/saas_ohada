        </div><!-- /p-4 lg:p-6 -->
    </main>

<?php if (isset($auth) && $auth->check()): ?>
<!-- Footer pour utilisateurs connectés -->
<footer class="lg:ml-64 bg-white border-t mt-auto">
    <div class="py-4 px-4 lg:px-6">
        <div class="flex flex-col md:flex-row justify-between items-center space-y-2 md:space-y-0">
            <p class="text-sm text-gray-500">
                &copy; <?= date('Y') ?> <?= APP_NAME ?> - Comptabilite SYSCOHADA Revise
            </p>
            <div class="flex space-x-4 text-sm text-gray-400">
                <a href="<?= BASE_URL ?>/pages/aide/" class="hover:text-gray-600">Aide</a>
                <a href="<?= BASE_URL ?>/pages/contact/" class="hover:text-gray-600">Contact</a>
                <span>v<?= APP_VERSION ?></span>
            </div>
        </div>
    </div>
</footer>
<?php else: ?>
</main>
<?php endif; ?>

<!-- Scripts utilitaires -->
<script>
    // Fonction pour afficher les notifications toast
    function showToast(message, type = 'success') {
        const colors = {
            success: 'bg-green-500',
            error: 'bg-red-500',
            warning: 'bg-yellow-500',
            info: 'bg-blue-500'
        };

        const toast = document.createElement('div');
        toast.className = `toast ${colors[type]} text-white px-6 py-3 rounded-lg shadow-lg`;
        toast.textContent = message;

        document.body.appendChild(toast);

        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateX(100%)';
            toast.style.transition = 'all 0.3s ease-out';
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    }

    // Fonction pour formater les montants
    function formatMoney(amount, currency = 'XOF') {
        return new Intl.NumberFormat('fr-FR', {
            style: 'currency',
            currency: currency,
            minimumFractionDigits: 0,
            maximumFractionDigits: 0
        }).format(amount);
    }

    // Fonction pour formater les dates
    function formatDate(dateString) {
        const date = new Date(dateString);
        return new Intl.DateTimeFormat('fr-FR', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric'
        }).format(date);
    }

    // CSRF Token pour les requetes AJAX
    const csrfToken = '<?= \ComptaSaaS\Core\Auth::generateCsrfToken() ?>';

    // Helper pour les requetes fetch avec CSRF
    async function fetchWithCsrf(url, options = {}) {
        const defaultOptions = {
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrfToken
            }
        };

        const mergedOptions = {
            ...defaultOptions,
            ...options,
            headers: {
                ...defaultOptions.headers,
                ...(options.headers || {})
            }
        };

        const response = await fetch(url, mergedOptions);
        return response.json();
    }

    // Confirmation de suppression
    function confirmDelete(message = 'Etes-vous sur de vouloir supprimer cet element ?') {
        return confirm(message);
    }
</script>

<?php if (isset($extraScripts)) echo $extraScripts; ?>

</body>
</html>
