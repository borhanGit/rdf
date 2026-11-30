    {{-- Payment Modal --}}
    <div
        id="paymentModal"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 px-4 backdrop-blur-sm"
    >

        <div
            class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-[#1C2434]"
            onclick="event.stopPropagation()"
        >

            {{-- Modal Header --}}
            <div class="flex items-start justify-between border-b border-neutral-200 px-6 py-5 dark:border-slate-700">

                <div>

                    <div class="flex items-center gap-3">

                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">

                            <svg
                                class="h-5 w-5"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="1.8"
                                    d="M12 8c-2.21 0-4 1.343-4 3s1.79 3 4 3 4 1.343 4 3-1.79 3-4 3m0-14v2m0 12v2m8-8a8 8 0 11-16 0 8 8 0 0116 0z"
                                />
                            </svg>

                        </div>

                        <div>

                            <h3 class="text-lg font-bold text-neutral-900 dark:text-white">
                                Record Cash Payment
                            </h3>

                            <p class="mt-0.5 text-sm text-neutral-500 dark:text-slate-400">
                                Order
                                <span
                                    id="modalOrderNumber"
                                    class="font-semibold text-neutral-700 dark:text-slate-300"
                                ></span>
                            </p>

                        </div>

                    </div>

                </div>


                <button
                    type="button"
                    onclick="closePaymentModal()"
                    class="rounded-lg p-2 text-neutral-400 transition hover:bg-neutral-100 hover:text-neutral-700 dark:hover:bg-slate-700 dark:hover:text-white"
                    aria-label="Close"
                >

                    <svg
                        class="h-5 w-5"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M6 18L18 6M6 6l12 12"
                        />
                    </svg>

                </button>

            </div>


            {{-- Payment Form --}}
            <form id="paymentForm" method="POST">

                @csrf

                <div class="space-y-5 px-6 py-6">

                    {{-- Outstanding Amount --}}
                    <div class="rounded-xl border border-rose-100 bg-rose-50 p-4 dark:border-rose-500/10 dark:bg-rose-500/10">

                        <div class="flex items-center justify-between">

                            <div>
                                <p class="text-xs font-medium text-rose-600 dark:text-rose-400">
                                    Outstanding Due
                                </p>

                                <p
                                    id="modalDueAmount"
                                    class="mt-1 text-2xl font-bold text-rose-700 dark:text-rose-400"
                                >
                                    ৳0.00
                                </p>
                            </div>

                            <div class="rounded-lg bg-white/70 px-3 py-2 text-xs font-semibold text-rose-600 dark:bg-slate-800/50 dark:text-rose-400">
                                Cash
                            </div>

                        </div>

                    </div>


                    {{-- Payment Amount --}}
                    <div>

                        <label
                            for="paymentAmount"
                            class="mb-2 block text-sm font-semibold text-neutral-700 dark:text-slate-300"
                        >
                            Payment Amount
                        </label>

                        <div class="relative">

                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-sm font-semibold text-neutral-500 dark:text-slate-400">
                                ৳
                            </span>

                            <input
                                type="number"
                                id="paymentAmount"
                                name="amount"
                                step="1"
                                min="1"
                                required
                                autocomplete="off"
                                class="w-full rounded-xl border border-neutral-300 bg-white py-3.5 pl-9 pr-4 text-lg font-semibold text-neutral-900 outline-none transition placeholder:text-neutral-400 focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-600 dark:bg-slate-800 dark:text-white"
                                placeholder="0.00"
                            />

                        </div>

                        <div class="mt-2 flex items-center justify-between">

                            <p class="text-xs text-neutral-500 dark:text-slate-400">
                                Enter the amount received in cash.
                            </p>

                            <button
                                type="button"
                                onclick="payFullAmount()"
                                class="text-xs font-semibold text-emerald-600 hover:underline dark:text-emerald-400"
                            >
                                Pay full amount
                            </button>

                        </div>

                        <p
                            id="paymentAmountError"
                            class="mt-2 hidden text-xs font-medium text-rose-600 dark:text-rose-400"
                        ></p>

                    </div>


                    {{-- Payment Method --}}
                    <div class="rounded-xl bg-neutral-50 px-4 py-3 dark:bg-slate-800/60">

                        <div class="flex items-center justify-between">

                            <div>

                                <p class="text-xs text-neutral-500 dark:text-slate-400">
                                    Payment Method
                                </p>

                                <p class="mt-0.5 text-sm font-semibold text-neutral-900 dark:text-white">
                                    Cash
                                </p>

                            </div>

                            <svg
                                class="h-5 w-5 text-emerald-600 dark:text-emerald-400"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M5 13l4 4L19 7"
                                />
                            </svg>

                        </div>

                    </div>

                </div>


                {{-- Modal Footer --}}
                <div class="flex items-center justify-end gap-3 border-t border-neutral-200 px-6 py-4 dark:border-slate-700">

                    <button
                        type="button"
                        onclick="closePaymentModal()"
                        class="rounded-xl border border-neutral-300 px-4 py-2.5 text-sm font-semibold text-neutral-700 transition hover:bg-neutral-50 dark:border-slate-600 dark:text-slate-300 dark:hover:bg-slate-800"
                    >
                        Cancel
                    </button>

                    <button
                        id="confirmPaymentButton"
                        type="submit"
                        class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 dark:focus:ring-offset-[#1C2434]"
                    >

                        <svg
                            class="h-4 w-4"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M5 13l4 4L19 7"
                            />
                        </svg>

                        Confirm Payment

                    </button>

                </div>

            </form>

        </div>

    </div>

@push('scripts')

<script>

    let currentDueAmount = 0;

    const paymentModal = document.getElementById('paymentModal');
    const paymentForm = document.getElementById('paymentForm');
    const paymentAmount = document.getElementById('paymentAmount');
    const paymentAmountError = document.getElementById('paymentAmountError');
    const confirmPaymentButton = document.getElementById('confirmPaymentButton');


    function openPaymentModal(orderId, orderNumber, dueAmount) {

        currentDueAmount = parseFloat(dueAmount);

        document.getElementById('modalOrderNumber').textContent = orderNumber;

        document.getElementById('modalDueAmount').textContent = formatMoney(currentDueAmount);

        /*
         * Default to full payment.
         * Admin can reduce this if they only want to
         * collect part of the outstanding amount.
         */
        paymentAmount.value = currentDueAmount.toFixed(2);

        paymentAmountError.textContent = '';
        paymentAmountError.classList.add('hidden');

        confirmPaymentButton.disabled = false;

        /*
         * Build:
         *
         * /admin/reports/due-orders/{customer}/orders/{order}/pay
         */
        paymentForm.action =
            "{{ url('/admin/reports/due-orders/' . $customer->id . '/orders') }}"
            + "/" + orderId + "/pay";

        paymentModal.classList.remove('hidden');
        paymentModal.classList.add('flex');

        setTimeout(() => {
            paymentAmount.focus();
            paymentAmount.select();
        }, 100);
    }


    function closePaymentModal() {

        paymentModal.classList.add('hidden');
        paymentModal.classList.remove('flex');

        paymentForm.reset();

        paymentAmountError.textContent = '';
        paymentAmountError.classList.add('hidden');

        confirmPaymentButton.disabled = false;
    }


    function payFullAmount() {

        paymentAmount.value = currentDueAmount.toFixed(2);

        validatePaymentAmount();
    }


    function validatePaymentAmount() {

        const amount = parseFloat(paymentAmount.value);

        paymentAmountError.classList.add('hidden');
        paymentAmountError.textContent = '';

        if (!amount || amount <= 0) {

            paymentAmountError.textContent =
                'Please enter a valid payment amount.';

            paymentAmountError.classList.remove('hidden');

            return false;
        }


        if (amount > currentDueAmount) {

            paymentAmountError.textContent =
                'Payment cannot be greater than the outstanding due amount.';

            paymentAmountError.classList.remove('hidden');

            return false;
        }


        return true;
    }


    paymentAmount.addEventListener('input', validatePaymentAmount);


    paymentForm.addEventListener('submit', function (event) {

        if (!validatePaymentAmount()) {

            event.preventDefault();

            return;
        }


        /*
         * Prevent double-click / duplicate payment.
         */
        confirmPaymentButton.disabled = true;

        confirmPaymentButton.innerHTML = `
            <svg
                class="h-4 w-4 animate-spin"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
            >
                <circle
                    class="opacity-25"
                    cx="12"
                    cy="12"
                    r="10"
                    stroke="currentColor"
                    stroke-width="4"
                ></circle>

                <path
                    class="opacity-75"
                    fill="currentColor"
                    d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"
                ></path>
            </svg>

            Processing...
        `;
    });


    /*
     * Close when clicking outside modal.
     */
    paymentModal.addEventListener('click', function (event) {

        if (event.target === paymentModal) {
            closePaymentModal();
        }

    });


    /*
     * Close with Escape key.
     */
    document.addEventListener('keydown', function (event) {

        if (event.key === 'Escape' &&
            !paymentModal.classList.contains('hidden')) {

            closePaymentModal();
        }

    });

</script>

@endpush
