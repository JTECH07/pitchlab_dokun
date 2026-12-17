<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Paiement KKiaPay · ƉƆKUN</title>
    <link href="https://fonts.bunny.net/css?family=dm-serif-display:400|manrope:400,600,700,800&display=swap" rel="stylesheet"/>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: { dokun: { green: '#064E3B', gold: '#C99424', ivory: '#F8F6F0', charcoal: '#17201D' } },
                    fontFamily: { sans: ['Manrope', 'sans-serif'], serif: ['"DM Serif Display"', 'serif'] }
                }
            }
        };
    </script>
    <script src="https://cdn.kkiapay.me/k.js"></script>
</head>
<body class="bg-dokun-ivory text-dokun-charcoal min-h-screen flex items-center justify-center px-4 py-10 font-sans">
    <main class="w-full max-w-lg bg-white rounded-3xl shadow-xl border border-black/5 p-8">
        <p class="text-xs font-bold uppercase tracking-widest text-dokun-gold mb-2">Paiement sécurisé</p>
        <h1 class="font-serif text-3xl text-dokun-green mb-4">KKiaPay</h1>

        <dl class="space-y-2 text-sm border-y border-black/5 py-4 mb-6">
            <div class="flex justify-between gap-4">
                <dt class="text-dokun-charcoal/60">Référence</dt>
                <dd class="font-bold break-all">{{ $reference }}</dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-dokun-charcoal/60">Montant</dt>
                <dd class="font-bold text-dokun-green">{{ number_format((int) $payment['amount'], 0, ',', ' ') }} {{ $payment['currency'] }}</dd>
            </div>
            @if(!empty($payment['description']))
                <div class="flex justify-between gap-4">
                    <dt class="text-dokun-charcoal/60">Objet</dt>
                    <dd class="text-right">{{ $payment['description'] }}</dd>
                </div>
            @endif
        </dl>

        <button type="button" id="kkiapay-pay"
            class="w-full py-4 bg-dokun-green text-white font-bold text-lg rounded-xl hover:bg-emerald-900 transition">
            Payer maintenant avec KKiaPay
        </button>
        <p class="text-xs text-dokun-charcoal/50 text-center mt-4">
            Mobile Money, carte bancaire ou portefeuille électronique. Le paiement est vérifié côté serveur avant confirmation.
        </p>
        <p id="kkiapay-error" class="hidden mt-4 rounded-xl bg-red-50 border border-red-200 text-red-700 p-4 text-sm"></p>
    </main>

    <script>
        const kkiapayReference = @json($reference);
        const kkiapayAmount = @json((int) $payment['amount']);
        const kkiapayPublicKey = @json($publicKey);
        const kkiapaySandbox = @json($sandbox);
        const kkiapayCallbackUrl = @json(route('kkiapay.callback'));
        const kkiapayCustomer = @json($payment['customer'] ?? []);
        const errorBox = document.getElementById('kkiapay-error');

        function showKkiapayError(message) {
            errorBox.textContent = message;
            errorBox.classList.remove('hidden');
        }

        function buildCallbackUrl(transactionId) {
            return kkiapayCallbackUrl
                + '?id=' + encodeURIComponent(transactionId || '')
                + '&ref=' + encodeURIComponent(kkiapayReference);
        }

        function openKkiapay() {
            if (typeof openKkiapayWidget !== 'function') {
                showKkiapayError("Le module de paiement KKiaPay n'a pas pu être chargé. Vérifiez votre connexion puis réessayez.");
                return;
            }

            try {
                openKkiapayWidget({
                    amount: kkiapayAmount,
                    key: kkiapayPublicKey,
                    sandbox: kkiapaySandbox,
                    partnerId: kkiapayReference,
                    data: kkiapayReference,
                    name: kkiapayCustomer.name || '',
                    email: kkiapayCustomer.email || '',
                    phone: kkiapayCustomer.phone || '',
                    theme: '#064E3B'
                });
            } catch (e) {
                showKkiapayError("Impossible d'ouvrir le guichet KKiaPay. Veuillez réessayer.");
            }
        }

        document.getElementById('kkiapay-pay').addEventListener('click', openKkiapay);

        if (typeof addSuccessListener === 'function') {
            addSuccessListener(function (response) {
                const transactionId = response && response.transactionId ? response.transactionId : '';
                if (!transactionId) {
                    showKkiapayError("KKiaPay n'a pas retourné de référence de transaction.");
                    return;
                }
                window.location.href = buildCallbackUrl(transactionId);
            });
        }

        if (typeof addFailedListener === 'function') {
            addFailedListener(function () {
                showKkiapayError("Le paiement n'a pas abouti. Aucun montant ne sera prélevé sans confirmation.");
            });
        }
    </script>
</body>
</html>
