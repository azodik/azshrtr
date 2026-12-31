export type SubscriptionInfo = {
    id: string;
    status: string;
    current_period_end: string | null;
    cancel_at: string | null;
    cancelled_at: string | null;
};

export type BillingInfo = {
    billing_enabled: boolean;
    can_manage_billing: boolean;
    plan: { name: string; slug: string };
    subscription: SubscriptionInfo | null;
};

export type InvoiceRow = {
    id: string;
    status: string | null;
    currency: string | null;
    amount: number | null;
    created_at: string | null;
    invoice_url: string | null;
    subscription_id: string | null;
};

export const VERIFY_POLL_MS = 4000;
export const VERIFY_MAX_MS = 120_000;
const CHECKOUT_STATUS_TTL_MS = 24 * 60 * 60 * 1000;

export type CheckoutReturnStatus = 'failed' | 'succeeded' | 'verifying';

type StoredCheckoutStatus = {
    status: CheckoutReturnStatus;
    at: number;
};

function checkoutStatusStorageKey(orgId: string): string {
    return `azshrtr.billing.checkout.${orgId}`;
}

export function readStoredCheckoutStatus(orgId: string): CheckoutReturnStatus | null {
    try {
        const raw = sessionStorage.getItem(checkoutStatusStorageKey(orgId));
        if (!raw) {
            return null;
        }
        const parsed = JSON.parse(raw) as StoredCheckoutStatus;
        if (
            !parsed ||
            typeof parsed.at !== 'number' ||
            Date.now() - parsed.at > CHECKOUT_STATUS_TTL_MS
        ) {
            sessionStorage.removeItem(checkoutStatusStorageKey(orgId));
            return null;
        }
        if (
            parsed.status === 'failed' ||
            parsed.status === 'succeeded' ||
            parsed.status === 'verifying'
        ) {
            return parsed.status;
        }
        return null;
    } catch {
        return null;
    }
}

export function writeStoredCheckoutStatus(orgId: string, status: CheckoutReturnStatus): void {
    try {
        const payload: StoredCheckoutStatus = { status, at: Date.now() };
        sessionStorage.setItem(checkoutStatusStorageKey(orgId), JSON.stringify(payload));
    } catch {
        // Ignore quota / private mode.
    }
}

export function formatInvoiceAmount(amount: number | null, currency: string | null): string {
    if (amount === null) {
        return '—';
    }

    const code = (currency ?? 'USD').toUpperCase();
    try {
        return new Intl.NumberFormat(undefined, {
            style: 'currency',
            currency: code,
        }).format(amount / 100);
    } catch {
        return `${(amount / 100).toFixed(2)} ${code}`;
    }
}
