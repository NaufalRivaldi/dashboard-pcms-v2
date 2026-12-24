import type { ReactNode } from 'react';

export default function EmptyFigures({ children }: { children: ReactNode }) {
    return (
        <p className="rounded-lg border p-8 text-center text-muted-foreground">
            {children}
        </p>
    );
}
