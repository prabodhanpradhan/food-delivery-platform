import {
    createContext,
    Dispatch,
    PropsWithChildren,
    SetStateAction,
    useContext,
    useEffect,
    useMemo,
    useState,
} from 'react';
import { usePage } from '@inertiajs/react';
import { PageProps } from '@/Types';

type CartCountContextValue = {
    cartCount: number;
    setCartCount: Dispatch<SetStateAction<number>>;
};

const CartCountContext = createContext<CartCountContextValue | null>(null);

export function CartCountProvider({ children }: PropsWithChildren) {
    const pageCount = usePage<PageProps>().props.cartCount ?? 0;
    const [cartCount, setCartCount] = useState(pageCount);

    useEffect(() => {
        setCartCount(pageCount);
    }, [pageCount]);

    const value = useMemo(() => ({ cartCount, setCartCount }), [cartCount]);

    return <CartCountContext.Provider value={value}>{children}</CartCountContext.Provider>;
}

export function useCartCount(): CartCountContextValue {
    const context = useContext(CartCountContext);
    if (!context) {
        throw new Error('useCartCount must be used within CartCountProvider');
    }
    return context;
}
