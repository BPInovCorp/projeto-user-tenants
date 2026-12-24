export type SubscriptionStatus =
    | 'trialing'
    | 'active'
    | 'past_due'
    | 'canceled';

export type PlanFeature =
    | 'advanced_branding'
    | 'audit_logs'
    | 'api_access'
    | 'priority_support'
    | 'export_reports';

export type PlanData = {
    name: string;
    slug: string;
    formatted_price: string;
    max_users: number | null;
    features: string[];
};

export type SubscriptionData = {
    status: SubscriptionStatus;
    status_label: string;
    on_trial: boolean;
    trial_days_remaining: number;
    is_trial_expiring_soon: boolean;
    plan: PlanData | null;
};

export type QuotaData = {
    current_users: number;
    max_users: number | null;
    is_unlimited: boolean;
    can_add_user: boolean;
};

export type TenantMemberItem = {
    id: number;
    user_id: number;
    name: string | null;
    email: string | null;
    role: string;
    role_label: string;
    permissions: string[];
    is_active: boolean;
    is_owner: boolean;
    joined_at: string | null;
};

export type BillingPlanItem = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    price_cents: number;
    formatted_price: string;
    billing_period: string;
    max_users: number | null;
    is_unlimited_users: boolean;
    features: string[];
    is_current: boolean;
    is_pending_downgrade: boolean;
    is_upgrade: boolean;
    is_downgrade: boolean;
    can_apply_immediate_downgrade?: boolean;
    prorated_amount_cents: number | null;
    formatted_prorated_amount: string | null;
};

export type SubscriptionCycleInfoData = {
    status: SubscriptionStatus;
    status_label: string;
    starts_at: string;
    current_period_starts_at: string | null;
    current_period_ends_at: string | null;
    ends_at: string | null;
    canceled_at: string | null;
    trial_ends_at: string | null;
    on_trial: boolean;
    is_canceled: boolean;
    has_pending_downgrade: boolean;
    days_remaining: number;
    pending_plan: {
        id: number;
        name: string;
        formatted_price: string;
    } | null;
};

export type AuditLogItem = {
    id: number;
    action: string;
    action_label: string;
    from_plan_name: string | null;
    to_plan_name: string | null;
    prorated_amount: string;
    user_name: string;
    description: string | null;
    created_at: string;
    created_at_formatted: string;
};
