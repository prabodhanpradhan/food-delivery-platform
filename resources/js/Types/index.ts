export type UserRole = 'customer' | 'restaurant_owner' | 'rider' | 'admin';

export type User = {
    id: number;
    name: string;
    email: string;
    role?: UserRole;
};

export type Restaurant = {
    id: number;
    name: string;
    slug: string;
    description?: string | null;
    cover_image?: string | null;
    city?: string | null;
    address_line?: string | null;
    delivery_fee?: string | number;
    delivery_time_minutes?: number;
    min_order_amount?: string | number;
    is_active?: boolean;
};

export type MenuItem = {
    id: number;
    name: string;
    description?: string | null;
    price: string | number;
    category?: string | null;
};

export type PageProps<T extends Record<string, unknown> = Record<string, unknown>> = T & {
    auth: {
        user: User | null;
    };
    app: {
        name: string;
    };
    cartCount?: number;
    locations?: string[];
    search?: {
        q?: string;
        location?: string;
    };
    payments?: {
        driver?: string;
        razorpay_enabled?: boolean;
        stripe_enabled?: boolean;
        stripe_key?: string | null;
        test_mode?: boolean;
    };
    flash?: {
        success?: string | null;
        error?: string | null;
    };
    errors?: Record<string, string>;
};
