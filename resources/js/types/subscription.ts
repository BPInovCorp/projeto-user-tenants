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
